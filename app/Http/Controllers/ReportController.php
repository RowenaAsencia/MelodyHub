<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** All reports. Each report is built from real database records. */
class ReportController extends Controller
{
    public const TYPES = [
        'Sales Reports' => [
            'sales-daily' => 'Daily Sales Report',
            'sales-weekly' => 'Weekly Sales Report',
            'sales-monthly' => 'Monthly Sales Report',
            'sales-annual' => 'Annual Sales Report',
            'product-sales' => 'Product Sales Report',
            'best-selling' => 'Best-Selling Products Report',
        ],
        'Inventory Reports' => [
            'inventory-current' => 'Current Inventory Report',
            'low-stock' => 'Low Stock Report',
            'out-of-stock' => 'Out of Stock Report',
        ],
        'Purchase Reports' => [
            'purchases' => 'Purchase Report',
            'supplier-purchases' => 'Supplier Purchase Report',
        ],
    ];

    public function index()
    {
        return view('reports.index', ['groups' => self::TYPES]);
    }

    public function show(Request $request, string $type)
    {
        return view('reports.show', ['report' => $this->build($request, $type)]);
    }

    public function printable(Request $request, string $type)
    {
        return view('reports.print', [
            'report' => $this->build($request, $type),
            'store' => Setting::where('key', 'store_name')->value('value') ?: 'MELODYHUB',
            'autoPrint' => $request->boolean('pdf'),
        ]);
    }

    public function export(Request $request, string $type)
    {
        $report = $this->build($request, $type);

        $rows = [
            [['v' => $report['title'], 'style' => 'bold']],
            ['Period: ' . $report['range']],
            ['Generated: ' . now()->format('M d, Y h:i A')],
            [],
            array_map(fn ($c) => ['v' => $c[0], 'style' => 'bold'], $report['columns']),
        ];
        foreach ($report['rows'] as $row) {
            $rows[] = array_map(fn ($value, $c) => $this->cell($value, $report['columns'][$c][1]), $row, array_keys($row));
        }
        $rows[] = [];
        foreach ($report['summary'] as [$label, $value, $kind]) {
            $rows[] = [['v' => $label, 'style' => 'bold'], $this->cell($value, $kind)];
        }

        $path = SimpleXlsx::build($rows, $report['title']);

        return response()->download($path, $type . '-' . now()->format('Ymd-His') . '.xlsx')->deleteFileAfterSend(true);
    }

    private function cell($value, string $kind): mixed
    {
        return match ($kind) {
            'money' => ['v' => round((float) $value, 2), 'style' => 'money'],
            'int' => (int) $value,
            default => (string) $value,
        };
    }

    // Builds the title, columns, rows and summary for one report.
    private function build(Request $request, string $type): array
    {
        $titles = array_merge(...array_values(self::TYPES));
        abort_unless(isset($titles[$type]), 404);

        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'category_id' => 'nullable|integer',
            'status' => 'nullable|in:pending,ordered,received,cancelled',
            'search' => 'nullable|string|max:100',
        ]);

        $from = $request->query('date_from');
        $to = $request->query('date_to');
        $search = trim((string) $request->query('search'));
        $category = $request->query('category_id');

        // The sales-by-period reports start with a sensible date range.
        if (! $from && ! $to && str_starts_with($type, 'sales-')) {
            $from = match ($type) {
                'sales-daily' => now()->subDays(29),
                'sales-weekly' => now()->subWeeks(11)->startOfWeek(),
                'sales-monthly' => now()->subMonths(11)->startOfMonth(),
                default => now()->subYears(4)->startOfYear(),
            };
            $from = $from->format('Y-m-d');
            $to = now()->format('Y-m-d');
        }

        $report = match ($type) {
            'sales-daily', 'sales-weekly', 'sales-monthly', 'sales-annual' => $this->salesByPeriod($type, $from, $to),
            'product-sales' => $this->productSales($from, $to, $category, $search, false),
            'best-selling' => $this->productSales($from, $to, $category, $search, true),
            'inventory-current', 'low-stock', 'out-of-stock' => $this->inventory($type, $category, $search),
            'purchases' => $this->purchases($from, $to, $request->query('status'), $search),
            'supplier-purchases' => $this->supplierPurchases($from, $to, $search),
        };

        $usesDates = ! in_array($type, ['inventory-current', 'low-stock', 'out-of-stock'], true);

        return $report + [
            'type' => $type,
            'title' => $titles[$type],
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'category' => $category,
            'status' => $request->query('status'),
            'range' => $usesDates ? $this->range($from, $to) : 'As of ' . now()->format('M d, Y h:i A'),
            'filters' => [
                'dates' => $usesDates,
                'category' => in_array($type, ['product-sales', 'best-selling', 'inventory-current', 'low-stock', 'out-of-stock'], true),
                'status' => $type === 'purchases',
                'search' => ! str_starts_with($type, 'sales-'),
            ],
            'categories' => Category::orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    private function range(?string $from, ?string $to): string
    {
        $fmt = fn ($d) => Carbon::parse($d)->format('M d, Y');

        return match (true) {
            $from && $to => $fmt($from) . ' - ' . $fmt($to),
            (bool) $from => 'From ' . $fmt($from),
            (bool) $to => 'Up to ' . $fmt($to),
            default => 'All dates',
        };
    }

    private function salesByPeriod(string $type, ?string $from, ?string $to): array
    {
        $sales = Sale::query()
            ->when($from, fn ($q) => $q->whereDate('sold_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sold_at', '<=', $to))
            ->orderBy('sold_at')
            ->get(['subtotal', 'discount', 'total', 'sold_at']);

        [$key, $label, $heading] = match ($type) {
            'sales-daily' => [fn ($d) => $d->format('Y-m-d'), fn ($d) => $d->format('M d, Y'), 'Date'],
            'sales-weekly' => [fn ($d) => $d->copy()->startOfWeek()->format('Y-m-d'), fn ($d) => 'Week of ' . $d->copy()->startOfWeek()->format('M d, Y'), 'Week'],
            'sales-monthly' => [fn ($d) => $d->format('Y-m'), fn ($d) => $d->format('F Y'), 'Month'],
            default => [fn ($d) => $d->format('Y'), fn ($d) => $d->format('Y'), 'Year'],
        };

        $rows = $sales->groupBy(fn ($s) => $key($s->sold_at))->map(fn ($group) => [
            $label($group->first()->sold_at),
            $group->count(),
            (float) $group->sum('subtotal'),
            (float) $group->sum('discount'),
            (float) $group->sum('total'),
        ])->values()->all();

        return [
            'columns' => [[$heading, 'text'], ['Transactions', 'int'], ['Subtotal', 'money'], ['Discount', 'money'], ['Total Sales', 'money']],
            'rows' => $rows,
            'summary' => [
                ['Total Transactions', $sales->count(), 'int'],
                ['Gross Sales', $sales->sum('subtotal'), 'money'],
                ['Total Discounts', $sales->sum('discount'), 'money'],
                ['Net Sales', $sales->sum('total'), 'money'],
            ],
        ];
    }

    private function productSales(?string $from, ?string $to, $category, string $search, bool $best): array
    {
        $query = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->when($from, fn ($q) => $q->whereDate('sales.sold_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sales.sold_at', '<=', $to))
            ->when($category, fn ($q) => $q->where('products.category_id', $category))
            ->when($search !== '', fn ($q) => $q->where('sale_items.product_name', 'like', "%{$search}%"))
            ->groupBy('sale_items.product_id', 'sale_items.product_name', 'categories.name')
            ->selectRaw('sale_items.product_name as name, categories.name as category, SUM(sale_items.quantity) as qty, SUM(sale_items.line_total) as revenue');

        $query = $best ? $query->orderByDesc('qty')->orderByDesc('revenue')->limit(10) : $query->orderByDesc('revenue');
        $data = $query->get();

        $rows = $data->values()->map(fn ($r, $i) => array_merge($best ? [$i + 1] : [], [$r->name, $r->category, (int) $r->qty, (float) $r->revenue]))->all();
        $columns = array_merge($best ? [['Rank', 'int']] : [], [['Product', 'text'], ['Category', 'text'], ['Units Sold', 'int'], ['Revenue', 'money']]);

        return [
            'columns' => $columns,
            'rows' => $rows,
            'summary' => [
                [$best ? 'Products Shown (Top 10)' : 'Products Sold', $data->count(), 'int'],
                ['Total Units Sold', $data->sum('qty'), 'int'],
                ['Total Revenue', $data->sum('revenue'), 'money'],
            ],
        ];
    }

    private function inventory(string $type, $category, string $search): array
    {
        $products = Product::with(['category', 'brand'])
            ->when($type !== 'inventory-current', fn ($q) => $q->where('is_active', true))
            ->when($type === 'low-stock', fn ($q) => $q->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'minimum_stock'))
            ->when($type === 'out-of-stock', fn ($q) => $q->where('stock_quantity', 0))
            ->when($category, fn ($q) => $q->where('category_id', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
            ->orderBy('name')->get();

        $rows = $products->map(fn ($p) => [
            $p->sku, $p->name, $p->category->name, $p->brand->name,
            (int) $p->stock_quantity, (int) $p->minimum_stock,
            (float) $p->purchase_price, (float) $p->purchase_price * $p->stock_quantity,
            ! $p->is_active ? 'Inactive' : ($p->stock_quantity == 0 ? 'Out of stock' : ($p->stock_quantity <= $p->minimum_stock ? 'Low stock' : 'OK')),
        ])->all();

        return [
            'columns' => [['Code', 'text'], ['Product', 'text'], ['Category', 'text'], ['Brand', 'text'], ['Stock', 'int'], ['Min. Stock', 'int'], ['Unit Cost', 'money'], ['Stock Value', 'money'], ['Status', 'text']],
            'rows' => $rows,
            'summary' => [
                ['Products', $products->count(), 'int'],
                ['Total Units in Stock', $products->sum('stock_quantity'), 'int'],
                ['Total Stock Value (at cost)', $products->sum(fn ($p) => $p->purchase_price * $p->stock_quantity), 'money'],
            ],
        ];
    }

    private function purchases(?string $from, ?string $to, ?string $status, string $search): array
    {
        $purchases = Purchase::with('supplier')->withCount('items')
            ->when($from, fn ($q) => $q->whereDate('purchase_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('purchase_date', '<=', $to))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('purchase_number', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"))))
            ->orderBy('purchase_date')->orderBy('id')->get();

        $valid = $purchases->where('status', '!=', 'cancelled');

        return [
            'columns' => [['Purchase No.', 'text'], ['Supplier', 'text'], ['Date', 'text'], ['Items', 'int'], ['Status', 'text'], ['Total Amount', 'money']],
            'rows' => $purchases->map(fn ($p) => [
                $p->purchase_number, $p->supplier->name, $p->purchase_date->format('M d, Y'),
                $p->items_count, ucfirst($p->status), (float) $p->total_amount,
            ])->all(),
            'summary' => [
                ['Purchases', $purchases->count(), 'int'],
                ['Total Amount (excluding cancelled)', $valid->sum('total_amount'), 'money'],
                ['Received Amount', $purchases->where('status', 'received')->sum('total_amount'), 'money'],
            ],
        ];
    }

    private function supplierPurchases(?string $from, ?string $to, string $search): array
    {
        $data = DB::table('purchases')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->where('purchases.status', '!=', 'cancelled')
            ->when($from, fn ($q) => $q->whereDate('purchases.purchase_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('purchases.purchase_date', '<=', $to))
            ->when($search !== '', fn ($q) => $q->where('suppliers.name', 'like', "%{$search}%"))
            ->groupBy('suppliers.id', 'suppliers.name')
            ->selectRaw('suppliers.name as name, COUNT(*) as purchases, SUM(purchases.total_amount) as total')
            ->orderByDesc('total')->get();

        return [
            'columns' => [['Supplier', 'text'], ['Purchases', 'int'], ['Total Amount', 'money']],
            'rows' => $data->map(fn ($r) => [$r->name, (int) $r->purchases, (float) $r->total])->all(),
            'summary' => [
                ['Suppliers', $data->count(), 'int'],
                ['Total Purchases (excluding cancelled)', $data->sum('purchases'), 'int'],
                ['Total Amount', $data->sum('total'), 'money'],
            ],
        ];
    }
}

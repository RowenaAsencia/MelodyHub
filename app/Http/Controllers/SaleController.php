<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sales history, the POS (new sale) screen, sale details and printable receipts. */
class SaleController extends Controller
{
    private const METHODS = ['Cash', 'GCash', 'Bank Transfer'];

    // Transaction history: search, filter by date / payment, sort, pagination.
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $query = Sale::query();

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('transaction_number', 'like', $term)->orWhere('customer_name', 'like', $term));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('sold_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('sold_at', '<=', $request->query('date_to'));
        }
        if (in_array($request->query('payment_method'), self::METHODS, true)) {
            $query->where('payment_method', $request->query('payment_method'));
        }

        $sort = $request->query('sort') === 'total' ? 'total' : 'sold_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        // The totals use their own query, before the Items count is added to the list query.
        $summary = (clone $query)->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')->first();
        $query->with('user')->withCount('items');

        return view('sales.index', [
            'sales' => $query->orderBy($sort, $direction)->orderByDesc('id')->paginate(10)->withQueryString(),
            'methods' => self::METHODS,
            'sort' => $sort,
            'direction' => $direction,
            'summary' => $summary,
        ]);
    }

    // The POS screen. Only active products that are in stock can be sold.
    public function create()
    {
        $products = Product::with('brand')
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'brand' => $p->brand->name,
                'price' => (float) $p->selling_price,
                'stock' => (int) $p->stock_quantity,
                'image' => $p->image ? asset('storage/' . $p->image) : null,
            ])->values();

        // After a failed submit, bring the cart back.
        $oldItems = collect(old('items', []))
            ->map(fn ($i) => ['id' => (int) ($i['product_id'] ?? 0), 'qty' => (int) ($i['quantity'] ?? 1)])
            ->values();

        return view('sales.create', [
            'products' => $products,
            'customers' => Customer::orderBy('full_name')->get(['id', 'full_name']),
            'methods' => self::METHODS,
            'oldItems' => $oldItems,
        ]);
    }

    // Process the payment. Prices, totals and stock are all re-checked here, never trusted from the browser.
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'discount_type' => 'required|in:amount,percent',
            'discount_value' => 'nullable|numeric|min:0|max:99999999',
            'payment_method' => 'required|in:' . implode(',', self::METHODS),
            'amount_paid' => 'required|numeric|min:0|max:99999999',
        ], [
            'items.required' => 'Add at least one product to the cart.',
            'items.min' => 'Add at least one product to the cart.',
        ]);

        $sale = DB::transaction(function () use ($data) {
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))
                ->lockForUpdate()->get()->keyBy('id');

            $lines = [];
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']];
                $qty = (int) $item['quantity'];

                if (! $product->is_active) {
                    throw ValidationException::withMessages(['items' => "{$product->name} is inactive and cannot be sold."]);
                }
                if ($qty > $product->stock_quantity) {
                    throw ValidationException::withMessages(['items' => "Not enough stock for {$product->name}. Available: {$product->stock_quantity}."]);
                }

                $lineTotal = round($qty * (float) $product->selling_price, 2);
                $subtotal += $lineTotal;
                $lines[] = ['product' => $product, 'qty' => $qty, 'price' => (float) $product->selling_price, 'total' => $lineTotal];
            }

            $value = (float) ($data['discount_value'] ?? 0);
            if ($data['discount_type'] === 'percent' && $value > 100) {
                throw ValidationException::withMessages(['discount_value' => 'Discount cannot be more than 100%.']);
            }
            $discount = $data['discount_type'] === 'percent' ? round($subtotal * $value / 100, 2) : round($value, 2);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount_value' => 'Discount cannot be more than the subtotal.']);
            }

            $total = round($subtotal - $discount, 2);
            $paid = round((float) $data['amount_paid'], 2);
            if ($paid < $total) {
                throw ValidationException::withMessages(['amount_paid' => 'Amount paid is less than the total.']);
            }

            $customer = $data['customer_id'] ? Customer::find($data['customer_id']) : null;
            $number = $this->nextNumber();

            $sale = Sale::create([
                'transaction_number' => $number,
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->full_name ?? 'Walk-in Customer',
                'user_id' => auth()->id(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'amount_paid' => $paid,
                'change_amount' => round($paid - $total, 2),
                'payment_status' => 'paid',
                'sold_at' => now(),
            ]);

            foreach ($lines as $line) {
                // The price is saved here so old sales stay correct even if the product price changes later.
                $sale->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['price'],
                    'line_total' => $line['total'],
                ]);

                StockService::change($line['product']->id, -$line['qty'], 'sale', "Sale {$number}");
            }

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('success', 'Sale completed successfully.');
    }

    public function show(Sale $sale)
    {
        return view('sales.show', ['sale' => $sale->load(['items', 'customer', 'user'])]);
    }

    public function receipt(Sale $sale)
    {
        return view('sales.receipt', [
            'sale' => $sale->load(['items', 'user']),
            'store' => [
                'name' => Setting::where('key', 'store_name')->value('value') ?: 'MELODYHUB',
                'address' => Setting::where('key', 'store_address')->value('value'),
                'contact' => Setting::where('key', 'contact_number')->value('value'),
            ],
        ]);
    }

    // MH-20261207-0001: the date plus a running number for that day.
    private function nextNumber(): string
    {
        $prefix = 'MH-' . now()->format('Ymd') . '-';
        $last = Sale::where('transaction_number', 'like', $prefix . '%')->orderByDesc('transaction_number')->value('transaction_number');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

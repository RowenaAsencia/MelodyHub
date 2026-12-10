<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Purchases from suppliers. Stock goes up only when a purchase is marked Received (once). */
class PurchaseController extends Controller
{
    private const STATUSES = ['pending', 'ordered', 'received', 'cancelled'];

    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $query = Purchase::query();

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('purchase_number', 'like', $term)
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $term)));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->query('date_to'));
        }
        if (in_array($request->query('status'), self::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->query('supplier_id'));
        }

        $sort = $request->query('sort') === 'total_amount' ? 'total_amount' : 'purchase_date';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        // The totals use their own query, before the Items count is added to the list query.
        $summary = (clone $query)->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')->first();
        $query->with(['supplier', 'user'])->withCount('items');

        return view('purchases.index', [
            'purchases' => $query->orderBy($sort, $direction)->orderByDesc('id')->paginate(10)->withQueryString(),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'sort' => $sort,
            'direction' => $direction,
            'summary' => $summary,
        ]);
    }

    public function create()
    {
        $products = Product::where('is_active', true)->orderBy('name')->get()
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => (float) $p->purchase_price])
            ->values();

        $oldItems = collect(old('items', []))
            ->map(fn ($i) => [
                'id' => (int) ($i['product_id'] ?? 0),
                'qty' => (int) ($i['quantity'] ?? 1),
                'price' => (float) ($i['purchase_price'] ?? 0),
            ])->values();

        return view('purchases.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => $products,
            'oldItems' => $oldItems,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date|before_or_equal:today',
            'status' => 'required|in:pending,ordered',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.purchase_price' => 'required|numeric|min:0|max:99999999',
        ], [
            'items.required' => 'Add at least one product to the purchase.',
            'items.min' => 'Add at least one product to the purchase.',
        ]);

        $purchase = DB::transaction(function () use ($data) {
            $total = 0;
            $lines = [];
            foreach ($data['items'] as $item) {
                $lineTotal = round($item['quantity'] * (float) $item['purchase_price'], 2);
                $total += $lineTotal;
                $lines[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'purchase_price' => round((float) $item['purchase_price'], 2),
                    'line_total' => $lineTotal,
                ];
            }

            $purchase = Purchase::create([
                'purchase_number' => $this->nextNumber(),
                'supplier_id' => $data['supplier_id'],
                'user_id' => auth()->id(),
                'purchase_date' => $data['purchase_date'],
                'total_amount' => round($total, 2),
                'status' => $data['status'],
            ]);
            $purchase->items()->createMany($lines);

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase created successfully.');
    }

    public function show(Purchase $purchase)
    {
        return view('purchases.show', ['purchase' => $purchase->load(['supplier', 'user', 'items.product'])]);
    }

    // Pending -> Ordered, or Pending / Ordered -> Cancelled. Receiving has its own action.
    public function updateStatus(Request $request, Purchase $purchase)
    {
        $status = $request->validate(['status' => 'required|in:ordered,cancelled'])['status'];

        DB::transaction(function () use ($purchase, $status) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            $allowed = $status === 'ordered' ? ['pending'] : ['pending', 'ordered'];

            if (! in_array($purchase->status, $allowed, true)) {
                throw ValidationException::withMessages(['status' => "A {$purchase->status} purchase cannot be changed to {$status}."]);
            }
            $purchase->update(['status' => $status]);
        });

        return back()->with('success', 'Purchase status updated successfully.');
    }

    // Adds the stock exactly once. The row is locked so a double click cannot add it twice.
    public function receive(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::lockForUpdate()->with('items')->findOrFail($purchase->id);

            if ($purchase->status === 'received') {
                throw ValidationException::withMessages(['status' => 'This purchase was already received.']);
            }
            if ($purchase->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'A cancelled purchase cannot be received.']);
            }

            foreach ($purchase->items as $item) {
                StockService::change($item->product_id, $item->quantity, 'purchase', "Purchase {$purchase->purchase_number}");
            }

            $purchase->update(['status' => 'received', 'received_at' => now()]);
        });

        return back()->with('success', 'Purchase received successfully.');
    }

    // PO-20261207-0001: the date plus a running number for that day.
    private function nextNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = Purchase::where('purchase_number', 'like', $prefix . '%')->orderByDesc('purchase_number')->value('purchase_number');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

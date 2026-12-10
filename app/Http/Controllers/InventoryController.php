<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->withSum(['stockMovements as stock_in' => fn ($q) => $q->where('quantity', '>', 0)], 'quantity')
            ->withSum(['stockMovements as stock_out' => fn ($q) => $q->where('quantity', '<', 0)], 'quantity')
            ->withMax('stockMovements as last_movement', 'created_at');

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }
        if ($request->query('stock') === 'low') {
            $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'minimum_stock');
        }
        if ($request->query('stock') === 'out') {
            $query->where('stock_quantity', 0);
        }

        $active = Product::where('is_active', true);

        return view('inventory.index', [
            'products' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'lowCount' => (clone $active)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'minimum_stock')->count(),
            'outCount' => (clone $active)->where('stock_quantity', 0)->count(),
        ]);
    }

    public function edit(Product $product)
    {
        return view('inventory.edit', ['product' => $product]);
    }

    public function stockIn(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:100000',
            'reason' => 'required|string|max:255',
        ]);

        StockService::change($product->id, (int) $data['quantity'], 'stock_in', $data['reason']);

        return redirect()->route('inventory.index')->with('success', 'Stock added successfully.');
    }

    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'new_stock' => 'required|integer|min:0|max:1000000',
            'adjust_reason' => 'required|string|max:255',
        ]);

        StockService::setTo($product->id, (int) $data['new_stock'], $data['adjust_reason']);

        return redirect()->route('inventory.index')->with('success', 'Stock adjusted successfully.');
    }

    public function history(Request $request)
    {
        $query = StockMovement::with(['product', 'user'])->latest()->latest('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->query('product_id'));
        }

        return view('inventory.history', [
            'movements' => $query->paginate(15)->withQueryString(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }
}

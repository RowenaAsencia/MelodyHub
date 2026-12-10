@extends('layouts.app')

@section('title', 'Inventory')

@section('content')
<div>Dashboard / Inventory</div>
<div class="bar-top">
    <h1>Inventory</h1>
    <a class="btn gold" href="{{ route('inventory.history') }}">Stock History</a>
</div>

@if ($lowCount || $outCount)
    <div class="alert bad">
        <a href="{{ route('inventory.index', ['stock' => 'low']) }}">{{ $lowCount }} low stock</a> &middot;
        <a href="{{ route('inventory.index', ['stock' => 'out']) }}">{{ $outCount }} out of stock</a>
    </div>
@endif

<div class="card">
    <form class="filters" method="GET" action="{{ route('inventory.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or code">
        <select name="category_id">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="stock">
            <option value="">All stock</option>
            <option value="low" @selected(request('stock') === 'low')>Low stock</option>
            <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
        </select>
        <button type="submit">Apply</button>
        <a class="btn gold" href="{{ route('inventory.index') }}">Reset</a>
    </form>

    <table>
        <tr><th>Product</th><th>Code</th><th>Stock In</th><th>Stock Out</th><th>Remaining</th><th>Alert</th><th>Last Updated</th><th>Actions</th></tr>
        @forelse ($products as $product)
            <tr>
                <td>{{ $product->name }}</td>
                <td>{{ $product->sku }}</td>
                <td>{{ (int) $product->stock_in }}</td>
                <td>{{ abs((int) $product->stock_out) }}</td>
                <td><b>{{ $product->stock_quantity }}</b></td>
                <td>{{ $product->stock_quantity == 0 ? 'Out of stock' : ($product->stock_quantity <= $product->minimum_stock ? 'Low stock' : 'OK') }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($product->last_movement ?? $product->updated_at)->format('M d, Y h:i A') }}</td>
                <td class="actions">
                    <a class="btn" href="{{ route('inventory.edit', $product) }}">Update Stock</a>
                    <a class="btn gold" href="{{ route('inventory.history', ['product_id' => $product->id]) }}">History</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8">No products found.</td></tr>
        @endforelse
    </table>

    {{ $products->links('crud.pagination') }}
</div>
@endsection

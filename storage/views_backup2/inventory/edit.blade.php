@extends('layouts.app')

@section('title', 'Update Stock')

@section('content')
<div>Dashboard / Inventory / Update Stock</div>
<h1>{{ $product->name }}</h1>
<p>Code: {{ $product->sku }} &middot; Current stock: <b>{{ $product->stock_quantity }}</b></p>

<div class="panels">
    <form class="card form" method="POST" action="{{ route('inventory.stock-in', $product) }}">
        @csrf
        <h2>Stock In (add stock)</h2>
        <label for="quantity">Quantity to add</label>
        <input id="quantity" type="number" name="quantity" min="1" value="{{ old('quantity') }}" required>
        <label for="reason">Reason</label>
        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" required>
        <p><button type="submit">Add Stock</button></p>
    </form>

    <form class="card form" method="POST" action="{{ route('inventory.adjust', $product) }}" onsubmit="return confirm('Change the stock count?')">
        @csrf
        <h2>Stock Adjustment (correct the count)</h2>
        <label for="new_stock">Actual stock count</label>
        <input id="new_stock" type="number" name="new_stock" min="0" value="{{ old('new_stock', $product->stock_quantity) }}" required>
        <label for="adjust_reason">Reason</label>
        <input id="adjust_reason" type="text" name="adjust_reason" value="{{ old('adjust_reason') }}" required>
        <p><button type="submit">Save Adjustment</button></p>
    </form>
</div>

<p><a class="btn gold" href="{{ route('inventory.index') }}">Back</a></p>
@endsection

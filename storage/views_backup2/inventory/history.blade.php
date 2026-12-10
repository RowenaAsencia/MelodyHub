@extends('layouts.app')

@section('title', 'Stock History')

@section('content')
<div>Dashboard / Inventory / History</div>
<div class="bar-top">
    <h1>Stock History</h1>
    <a class="btn gold" href="{{ route('inventory.index') }}">Back to Inventory</a>
</div>

<div class="card">
    <form class="filters" method="GET" action="{{ route('inventory.history') }}">
        <select name="product_id">
            <option value="">All products</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected((string) request('product_id') === (string) $product->id)>{{ $product->name }}</option>
            @endforeach
        </select>
        <button type="submit">Apply</button>
    </form>

    <table>
        <tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Previous</th><th>New</th><th>Reason</th><th>User</th></tr>
        @forelse ($movements as $movement)
            <tr>
                <td>{{ $movement->created_at->format('M d, Y h:i A') }}</td>
                <td>{{ $movement->product->name }}</td>
                <td>{{ ucwords(str_replace('_', ' ', $movement->type)) }}</td>
                <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                <td>{{ $movement->previous_stock }}</td>
                <td>{{ $movement->new_stock }}</td>
                <td>{{ $movement->reason }}</td>
                <td>{{ $movement->user->name }}</td>
            </tr>
        @empty
            <tr><td colspan="8">No stock movements yet.</td></tr>
        @endforelse
    </table>

    {{ $movements->links('crud.pagination') }}
</div>
@endsection

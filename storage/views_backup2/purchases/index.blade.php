@extends('layouts.app')

@section('title', 'Purchases')

@section('content')
<div>Dashboard / Purchases</div>
<div class="bar-top">
    <h1>Purchases</h1>
    <a class="btn gold" href="{{ route('purchases.create') }}">+ New Purchase</a>
</div>

<div class="card">
    <form class="filters" method="GET" action="{{ route('purchases.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Purchase no. or supplier">
        <select name="supplier_id">
            <option value="">All suppliers</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" title="From date">
        <input type="date" name="date_to" value="{{ request('date_to') }}" title="To date">
        <select name="sort">
            <option value="purchase_date" @selected($sort === 'purchase_date')>Sort: Date</option>
            <option value="total_amount" @selected($sort === 'total_amount')>Sort: Total</option>
        </select>
        <select name="direction">
            <option value="desc" @selected($direction === 'desc')>Descending</option>
            <option value="asc" @selected($direction === 'asc')>Ascending</option>
        </select>
        <button type="submit">Apply</button>
        <a class="btn gold" href="{{ route('purchases.index') }}">Reset</a>
    </form>

    <p><b>{{ $summary->count }}</b> purchase(s) &middot; Total: <b>₱{{ number_format($summary->total, 2) }}</b></p>

    <table>
        <tr><th>Purchase No.</th><th>Supplier</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Actions</th></tr>
        @forelse ($purchases as $purchase)
            <tr>
                <td>{{ $purchase->purchase_number }}</td>
                <td>{{ $purchase->supplier->name }}</td>
                <td>{{ $purchase->purchase_date->format('M d, Y') }}</td>
                <td>{{ $purchase->items_count }}</td>
                <td>₱{{ number_format($purchase->total_amount, 2) }}</td>
                <td>{{ ucfirst($purchase->status) }}</td>
                <td class="actions"><a class="btn" href="{{ route('purchases.show', $purchase) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="7">No purchases found.</td></tr>
        @endforelse
    </table>

    {{ $purchases->links('crud.pagination') }}
</div>
@endsection

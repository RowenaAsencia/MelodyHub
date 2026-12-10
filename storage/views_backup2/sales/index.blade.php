@extends('layouts.app')

@section('title', 'Sales')

@section('content')
<div>Dashboard / Sales</div>
<div class="bar-top">
    <h1>Sales</h1>
    <a class="btn gold" href="{{ route('sales.create') }}">+ New Sale</a>
</div>

<div class="card">
    <form class="filters" method="GET" action="{{ route('sales.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Transaction no. or customer">
        <input type="date" name="date_from" value="{{ request('date_from') }}" title="From date">
        <input type="date" name="date_to" value="{{ request('date_to') }}" title="To date">
        <select name="payment_method">
            <option value="">All payments</option>
            @foreach ($methods as $method)
                <option value="{{ $method }}" @selected(request('payment_method') === $method)>{{ $method }}</option>
            @endforeach
        </select>
        <select name="sort">
            <option value="sold_at" @selected($sort === 'sold_at')>Sort: Date</option>
            <option value="total" @selected($sort === 'total')>Sort: Total</option>
        </select>
        <select name="direction">
            <option value="desc" @selected($direction === 'desc')>Descending</option>
            <option value="asc" @selected($direction === 'asc')>Ascending</option>
        </select>
        <button type="submit">Apply</button>
        <a class="btn gold" href="{{ route('sales.index') }}">Reset</a>
    </form>

    <p><b>{{ $summary->count }}</b> transaction(s) &middot; Total: <b>₱{{ number_format($summary->total, 2) }}</b></p>

    <table>
        <tr><th>Transaction No.</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Cashier</th><th>Actions</th></tr>
        @forelse ($sales as $sale)
            <tr>
                <td>{{ $sale->transaction_number }}</td>
                <td>{{ $sale->sold_at->format('M d, Y h:i A') }}</td>
                <td>{{ $sale->customer_name }}</td>
                <td>{{ $sale->items_count }}</td>
                <td>₱{{ number_format($sale->total, 2) }}</td>
                <td>{{ $sale->payment_method }}</td>
                <td>{{ ucfirst($sale->payment_status) }}</td>
                <td>{{ $sale->user->name }}</td>
                <td class="actions">
                    <a class="btn" href="{{ route('sales.show', $sale) }}">View</a>
                    <a class="btn gold" href="{{ route('sales.receipt', $sale) }}" target="_blank">Receipt</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="9">No sales found.</td></tr>
        @endforelse
    </table>

    {{ $sales->links('crud.pagination') }}
</div>
@endsection

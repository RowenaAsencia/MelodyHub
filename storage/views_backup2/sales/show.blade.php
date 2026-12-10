@extends('layouts.app')

@section('title', $sale->transaction_number)

@section('content')
<div>Dashboard / <a href="{{ route('sales.index') }}">Sales</a> / {{ $sale->transaction_number }}</div>
<div class="bar-top">
    <h1>Sale {{ $sale->transaction_number }}</h1>
    <div>
        <a class="btn gold" href="{{ route('sales.receipt', $sale) }}" target="_blank">Print Receipt</a>
        <a class="btn" href="{{ route('sales.create') }}">+ New Sale</a>
        <a class="btn" href="{{ route('sales.index') }}">Back</a>
    </div>
</div>

<div class="panels">
    <div class="card">
        <h2>Transaction</h2>
        <table>
            <tr><th>Date</th><td>{{ $sale->sold_at->format('M d, Y h:i A') }}</td></tr>
            <tr><th>Customer</th><td>{{ $sale->customer_name }}</td></tr>
            <tr><th>Cashier</th><td>{{ $sale->user->name }}</td></tr>
            <tr><th>Payment Method</th><td>{{ $sale->payment_method }}</td></tr>
            <tr><th>Payment Status</th><td>{{ ucfirst($sale->payment_status) }}</td></tr>
        </table>
    </div>
    <div class="card">
        <h2>Payment</h2>
        <table>
            <tr><th>Subtotal</th><td>₱{{ number_format($sale->subtotal, 2) }}</td></tr>
            <tr><th>Discount</th><td>₱{{ number_format($sale->discount, 2) }}</td></tr>
            <tr><th>Total</th><td><b>₱{{ number_format($sale->total, 2) }}</b></td></tr>
            <tr><th>Amount Paid</th><td>₱{{ number_format($sale->amount_paid, 2) }}</td></tr>
            <tr><th>Change</th><td>₱{{ number_format($sale->change_amount, 2) }}</td></tr>
        </table>
    </div>
</div>

<div class="card wide">
    <h2>Products Purchased</h2>
    <table>
        <tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total</th></tr>
        @foreach ($sale->items as $item)
            <tr>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>₱{{ number_format($item->unit_price, 2) }}</td>
                <td>₱{{ number_format($item->line_total, 2) }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endsection

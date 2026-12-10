@extends('layouts.app')

@section('title', $purchase->purchase_number)

@section('content')
<div>Dashboard / <a href="{{ route('purchases.index') }}">Purchases</a> / {{ $purchase->purchase_number }}</div>
<div class="bar-top">
    <h1>Purchase {{ $purchase->purchase_number }}</h1>
    <div class="actions">
        @if ($purchase->status === 'pending')
            <form method="POST" action="{{ route('purchases.status', $purchase) }}">
                @csrf
                <input type="hidden" name="status" value="ordered">
                <button type="submit">Mark as Ordered</button>
            </form>
        @endif
        @if (in_array($purchase->status, ['pending', 'ordered']))
            <form method="POST" action="{{ route('purchases.receive', $purchase) }}" onsubmit="return confirm('Mark as received? This adds the stock to inventory.')">
                @csrf
                <button type="submit" class="gold">Receive Purchase</button>
            </form>
            <form method="POST" action="{{ route('purchases.status', $purchase) }}" onsubmit="return confirm('Cancel this purchase?')">
                @csrf
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="red">Cancel</button>
            </form>
        @endif
        <a class="btn" href="{{ route('purchases.index') }}">Back</a>
    </div>
</div>

<div class="card">
    <table>
        <tr><th>Supplier</th><td>{{ $purchase->supplier->name }}</td></tr>
        <tr><th>Purchase Date</th><td>{{ $purchase->purchase_date->format('M d, Y') }}</td></tr>
        <tr><th>Status</th><td><b>{{ ucfirst($purchase->status) }}</b></td></tr>
        @if ($purchase->received_at)
            <tr><th>Received On</th><td>{{ $purchase->received_at->format('M d, Y h:i A') }}</td></tr>
        @endif
        <tr><th>Created By</th><td>{{ $purchase->user->name }}</td></tr>
    </table>
</div>

<div class="card wide">
    <h2>Products</h2>
    <table>
        <tr><th>Product</th><th>Code</th><th>Quantity</th><th>Purchase Price</th><th>Total</th></tr>
        @foreach ($purchase->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td>{{ $item->product->sku }}</td>
                <td>{{ $item->quantity }}</td>
                <td>₱{{ number_format($item->purchase_price, 2) }}</td>
                <td>₱{{ number_format($item->line_total, 2) }}</td>
            </tr>
        @endforeach
        <tr><th colspan="4">Total Amount</th><th>₱{{ number_format($purchase->total_amount, 2) }}</th></tr>
    </table>
</div>
@endsection

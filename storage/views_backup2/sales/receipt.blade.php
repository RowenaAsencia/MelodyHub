<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt {{ $sale->transaction_number }}</title>
<style>
body{font-family:'Courier New',monospace;font-size:13px;color:#000;background:#f0f0f0;margin:0;padding:20px}
.receipt{width:320px;max-width:100%;margin:0 auto;background:#fff;padding:18px}
.c{text-align:center}h1{font-size:18px;margin:0}hr{border:0;border-top:1px dashed #000;margin:10px 0}
table{width:100%;border-collapse:collapse}td{padding:2px 0;vertical-align:top}.r{text-align:right}
.tools{text-align:center;margin-bottom:14px}.tools button,.tools a{font:inherit;padding:8px 14px;margin:0 4px;border:0;border-radius:6px;background:#541C2B;color:#fff;text-decoration:none;cursor:pointer}
@media print{body{background:#fff;padding:0}.tools{display:none}.receipt{width:100%;padding:0}}
</style>
</head>
<body>
<div class="tools">
    <button type="button" onclick="window.print()">Print</button>
    <a href="{{ route('sales.show', $sale) }}">Back</a>
</div>
<div class="receipt">
    <div class="c">
        <h1>{{ $store['name'] }}</h1>
        @if ($store['address']) <div>{{ $store['address'] }}</div> @endif
        @if ($store['contact']) <div>{{ $store['contact'] }}</div> @endif
    </div>
    <hr>
    <div>Receipt No: {{ $sale->transaction_number }}</div>
    <div>Date: {{ $sale->sold_at->format('M d, Y h:i A') }}</div>
    <div>Customer: {{ $sale->customer_name }}</div>
    <div>Cashier: {{ $sale->user->name }}</div>
    <hr>
    <table>
        @foreach ($sale->items as $item)
            <tr><td colspan="2">{{ $item->product_name }}</td></tr>
            <tr><td>{{ $item->quantity }} x ₱{{ number_format($item->unit_price, 2) }}</td><td class="r">₱{{ number_format($item->line_total, 2) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r">₱{{ number_format($sale->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="r">-₱{{ number_format($sale->discount, 2) }}</td></tr>
        <tr><td><b>TOTAL</b></td><td class="r"><b>₱{{ number_format($sale->total, 2) }}</b></td></tr>
        <tr><td>{{ $sale->payment_method }}</td><td class="r">₱{{ number_format($sale->amount_paid, 2) }}</td></tr>
        <tr><td>Change</td><td class="r">₱{{ number_format($sale->change_amount, 2) }}</td></tr>
    </table>
    <hr>
    <div class="c">Thank you for shopping!</div>
</div>
</body>
</html>

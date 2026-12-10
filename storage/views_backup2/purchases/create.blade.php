@extends('layouts.app')

@section('title', 'New Purchase')

@section('content')
<style>
.pf label{display:block;margin:10px 0 4px}.pf select,.pf input{width:100%}
.addrow{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;align-items:end}
.addrow label{margin:0 0 4px}
@media(max-width:700px){.addrow{grid-template-columns:1fr}}
.row-s{display:flex;justify-content:space-between;margin-top:12px;font-size:18px;color:#541C2B}
</style>

<div>Dashboard / <a href="{{ route('purchases.index') }}">Purchases</a> / New Purchase</div>
<div class="bar-top">
    <h1>New Purchase</h1>
    <a class="btn" href="{{ route('purchases.index') }}">Back</a>
</div>

<form id="purchaseForm" method="POST" action="{{ route('purchases.store') }}" class="pf">
    @csrf
    <div class="card">
        <h2>Purchase Details</h2>
        <div class="panels" style="margin-top:0">
            <div>
                <label for="supplier_id">Supplier</label>
                <select name="supplier_id" id="supplier_id" required>
                    <option value="">Select supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="purchase_date">Purchase Date</label>
                <input type="date" name="purchase_date" id="purchase_date" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
            </div>
            <div>
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                    <option value="ordered" @selected(old('status') === 'ordered')>Ordered</option>
                </select>
            </div>
        </div>
    </div>

    <div class="card wide">
        <h2>Products</h2>
        <div class="addrow">
            <div>
                <label for="product">Product</label>
                <select id="product">
                    <option value="">Select product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product['id'] }}">{{ $product['name'] }} ({{ $product['sku'] }})</option>
                    @endforeach
                </select>
            </div>
            <div><label for="qty">Quantity</label><input type="number" id="qty" min="1" value="1"></div>
            <div><label for="price">Purchase Price</label><input type="number" id="price" min="0" step="0.01"></div>
            <button type="button" id="add">Add</button>
        </div>

        <table style="margin-top:14px">
            <thead><tr><th>Product</th><th>Quantity</th><th>Purchase Price</th><th>Total</th><th></th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
        <div id="empty" style="color:#777;padding:10px 0">No products added yet.</div>
        <div id="hidden"></div>
        <div class="row-s"><b>Total Cost</b><b id="total">₱0.00</b></div>
    </div>

    <button type="submit" style="margin-top:14px;padding:12px 22px">Save Purchase</button>
</form>

<script>
const products = @json($products);
const oldItems = @json($oldItems);
const byId = Object.fromEntries(products.map(p => [p.id, p]));
const items = {};                        // product id -> {qty, price}
const peso = n => '₱' + Number(n).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const $ = id => document.getElementById(id);

oldItems.forEach(i => { if (byId[i.id]) items[i.id] = {qty: Math.max(i.qty, 1), price: i.price}; });

function el(tag, text, attrs = {}) {
    const e = document.createElement(tag);
    if (text !== undefined) e.textContent = text;
    Object.assign(e, attrs);
    return e;
}

$('product').onchange = () => { const p = byId[$('product').value]; if (p) $('price').value = p.price.toFixed(2); };

$('add').onclick = () => {
    const id = $('product').value;
    const qty = parseInt($('qty').value, 10);
    const price = parseFloat($('price').value);
    if (!id) { alert('Select a product.'); return; }
    if (!qty || qty < 1) { alert('Quantity must be at least 1.'); return; }
    if (isNaN(price) || price < 0) { alert('Enter a valid purchase price.'); return; }
    items[id] = {qty: (items[id]?.qty || 0) + qty, price};
    $('product').value = ''; $('qty').value = 1; $('price').value = '';
    render();
};

function render() {
    const body = $('rows'), hidden = $('hidden');
    body.replaceChildren(); hidden.replaceChildren();
    const ids = Object.keys(items);
    $('empty').style.display = ids.length ? 'none' : 'block';
    let total = 0;

    ids.forEach((id, i) => {
        const p = byId[id], it = items[id];
        const line = Math.round(it.qty * it.price * 100) / 100;
        total += line;

        const qty = el('input', undefined, {type: 'number', min: 1, value: it.qty, style: 'width:80px'});
        qty.onchange = () => { it.qty = Math.max(parseInt(qty.value, 10) || 1, 1); render(); };
        const price = el('input', undefined, {type: 'number', min: 0, step: '0.01', value: it.price, style: 'width:110px'});
        price.onchange = () => { it.price = Math.max(parseFloat(price.value) || 0, 0); render(); };
        const rm = el('button', 'Remove', {type: 'button', className: 'red'});
        rm.onclick = () => { delete items[id]; render(); };

        const tr = el('tr');
        const t1 = el('td', p.name), t2 = el('td'), t3 = el('td'), t5 = el('td');
        t2.append(qty); t3.append(price); t5.append(rm);
        tr.append(t1, t2, t3, el('td', peso(line)), t5);
        body.append(tr);

        hidden.append(
            el('input', undefined, {type: 'hidden', name: `items[${i}][product_id]`, value: id}),
            el('input', undefined, {type: 'hidden', name: `items[${i}][quantity]`, value: it.qty}),
            el('input', undefined, {type: 'hidden', name: `items[${i}][purchase_price]`, value: it.price})
        );
    });
    $('total').textContent = peso(total);
}

$('purchaseForm').onsubmit = e => {
    if (!Object.keys(items).length) { e.preventDefault(); alert('Add at least one product.'); }
};

render();
</script>
@endsection

@extends('layouts.app')

@section('title', 'New Sale')

@section('content')
<style>
.pos{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,1fr);gap:14px;align-items:start}
@media(max-width:900px){.pos{grid-template-columns:1fr}}
.plist{max-height:520px;overflow-y:auto;display:grid;gap:8px;margin-top:10px}
.pitem{display:flex;gap:10px;align-items:center;padding:8px;border:1px solid #eee;border-radius:10px}
.pitem .info{flex:1;min-width:0}.pitem small{color:#777;display:block}
.pitem .ph{width:48px;height:48px;border-radius:8px;background:#f1ece2;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.qty{width:70px}.row-s{display:flex;justify-content:space-between;margin:6px 0}
.pos .form{max-width:none}.pos label{display:block;margin:10px 0 4px}.pos select,.pos input{width:100%}
.cart-row td{vertical-align:middle}.cart-row input{width:70px}
.grand{font-size:20px;color:#541C2B}
</style>

<div>Dashboard / <a href="{{ route('sales.index') }}">Sales</a> / New Sale</div>
<div class="bar-top">
    <h1>New Sale</h1>
    <a class="btn" href="{{ route('sales.index') }}">Sales History</a>
</div>

<form id="saleForm" method="POST" action="{{ route('sales.store') }}" class="pos">
    @csrf
    <div class="card">
        <h2>Products</h2>
        <input type="text" id="search" placeholder="Search product name, code or brand..." autocomplete="off">
        <div class="plist" id="plist"></div>
    </div>

    <div>
        <div class="card">
            <h2>Cart</h2>
            <table>
                <thead><tr><th>Product</th><th>Qty</th><th>Total</th><th></th></tr></thead>
                <tbody id="cart"></tbody>
            </table>
            <div id="empty" style="color:#777;padding:10px 0">Cart is empty. Click "Add" on a product.</div>
            <div id="hidden"></div>
        </div>

        <div class="card wide">
            <h2>Payment</h2>

            <label for="customer_id">Customer</label>
            <select name="customer_id" id="customer_id">
                <option value="">Walk-in Customer</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->full_name }}</option>
                @endforeach
            </select>

            <label for="discount_value">Discount</label>
            <div style="display:flex;gap:8px">
                <select name="discount_type" id="discount_type" style="width:110px">
                    <option value="amount" @selected(old('discount_type') === 'amount')>₱ Amount</option>
                    <option value="percent" @selected(old('discount_type') === 'percent')>% Percent</option>
                </select>
                <input type="number" name="discount_value" id="discount_value" min="0" step="0.01" value="{{ old('discount_value', 0) }}">
            </div>

            <label for="payment_method">Payment Method</label>
            <select name="payment_method" id="payment_method">
                @foreach ($methods as $method)
                    <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                @endforeach
            </select>

            <label for="amount_paid">Amount Paid</label>
            <input type="number" name="amount_paid" id="amount_paid" min="0" step="0.01" value="{{ old('amount_paid') }}" required>

            <div style="margin-top:14px">
                <div class="row-s"><span>Subtotal</span><span id="subtotal">₱0.00</span></div>
                <div class="row-s"><span>Discount</span><span id="discount">-₱0.00</span></div>
                <div class="row-s grand"><b>Total</b><b id="total">₱0.00</b></div>
                <div class="row-s"><span>Change</span><span id="change">₱0.00</span></div>
            </div>

            <button type="submit" id="pay" style="width:100%;margin-top:10px;padding:12px">Process Payment</button>
        </div>
    </div>
</form>

<script>
const products = @json($products);
const oldItems = @json($oldItems);
const cart = {};                         // product id -> quantity
const byId = Object.fromEntries(products.map(p => [p.id, p]));
const peso = n => '₱' + Number(n).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const $ = id => document.getElementById(id);

oldItems.forEach(i => { if (byId[i.id]) cart[i.id] = Math.min(Math.max(i.qty, 1), byId[i.id].stock); });

function el(tag, text, attrs = {}) {
    const e = document.createElement(tag);
    if (text !== undefined) e.textContent = text;
    Object.assign(e, attrs);
    return e;
}

function renderProducts() {
    const term = $('search').value.trim().toLowerCase();
    const box = $('plist');
    box.replaceChildren();
    const list = products.filter(p => !term || (p.name + ' ' + p.sku + ' ' + p.brand).toLowerCase().includes(term));
    if (!list.length) box.append(el('div', 'No products found.'));
    list.forEach(p => {
        const row = el('div', undefined, {className: 'pitem'});
        const ph = el('div', undefined, {className: 'ph'});
        if (p.image) ph.append(el('img', undefined, {src: p.image, className: 'thumb', alt: ''}));
        else ph.textContent = '♪';
        const info = el('div', undefined, {className: 'info'});
        info.append(el('b', p.name), el('small', p.brand + ' · ' + p.sku + ' · Stock: ' + p.stock), el('small', peso(p.price)));
        const add = el('button', 'Add', {type: 'button'});
        add.onclick = () => addToCart(p.id);
        row.append(ph, info, add);
        box.append(row);
    });
}

function addToCart(id) {
    const p = byId[id];
    if ((cart[id] || 0) >= p.stock) { alert('Only ' + p.stock + ' in stock for ' + p.name + '.'); return; }
    cart[id] = (cart[id] || 0) + 1;
    renderCart();
}

function renderCart() {
    const body = $('cart'), hidden = $('hidden');
    body.replaceChildren(); hidden.replaceChildren();
    const ids = Object.keys(cart);
    $('empty').style.display = ids.length ? 'none' : 'block';

    ids.forEach((id, i) => {
        const p = byId[id];
        const tr = el('tr', undefined, {className: 'cart-row'});
        const name = el('td'); name.append(el('b', p.name), el('small', peso(p.price), {style: 'display:block;color:#777'}));
        const qtyTd = el('td');
        const qty = el('input', undefined, {type: 'number', min: 1, max: p.stock, value: cart[id]});
        qty.onchange = () => {
            let v = parseInt(qty.value, 10);
            if (!v || v < 1) v = 1;
            if (v > p.stock) { alert('Only ' + p.stock + ' in stock.'); v = p.stock; }
            cart[id] = v; renderCart();
        };
        qtyTd.append(qty);
        const rm = el('button', 'Remove', {type: 'button', className: 'red'});
        rm.onclick = () => { delete cart[id]; renderCart(); };
        const rmTd = el('td'); rmTd.append(rm);
        tr.append(name, qtyTd, el('td', peso(p.price * cart[id])), rmTd);
        body.append(tr);

        hidden.append(
            el('input', undefined, {type: 'hidden', name: `items[${i}][product_id]`, value: id}),
            el('input', undefined, {type: 'hidden', name: `items[${i}][quantity]`, value: cart[id]})
        );
    });
    totals();
}

function totals() {
    const subtotal = Object.keys(cart).reduce((s, id) => s + byId[id].price * cart[id], 0);
    const v = parseFloat($('discount_value').value) || 0;
    let discount = $('discount_type').value === 'percent' ? subtotal * v / 100 : v;
    discount = Math.min(Math.max(discount, 0), subtotal);
    const total = Math.round((subtotal - discount) * 100) / 100;

    $('subtotal').textContent = peso(subtotal);
    $('discount').textContent = '-' + peso(discount);
    $('total').textContent = peso(total);

    // GCash and bank transfer are paid exactly; cash can be any amount from the customer.
    const cash = $('payment_method').value === 'Cash';
    if (!cash) $('amount_paid').value = total.toFixed(2);
    $('amount_paid').readOnly = !cash;
    const paid = parseFloat($('amount_paid').value) || 0;
    $('change').textContent = peso(Math.max(paid - total, 0));
}

$('search').oninput = renderProducts;
['discount_type', 'discount_value', 'payment_method', 'amount_paid'].forEach(id => $(id).addEventListener('input', totals));

$('saleForm').onsubmit = e => {
    if (!Object.keys(cart).length) { e.preventDefault(); alert('Add at least one product to the cart.'); return; }
    if (!confirm('Process this payment?')) e.preventDefault();
};

renderProducts();
renderCart();
</script>
@endsection

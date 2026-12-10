@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $palette = ['#7a0a26', '#C49A42', '#b3405f', '#e0c27a', '#4a0d1c'];

    $icons = [
        'box'    => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'peso'   => '<path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'users'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'alert'  => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
        'xcircle'=> '<circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/>',
    ];

    $meta = [
        'Total Products'        => ['box',     'maroon'],
        'Total Categories'      => ['grid',    'gold'],
        'Total Sales'           => ['peso',    'maroon'],
        'Total Customers'       => ['users',   'gold'],
        'Low Stock Products'    => ['alert',   'amber'],
        'Out of Stock Products' => ['xcircle', 'red'],
    ];
@endphp

<div class="dash">
    <div class="dash-head">

</div>

    {{-- KPI cards --}}
    <div class="kpis">
        @foreach ($cards as $label => $value)
            @php [$icon, $tone] = $meta[$label] ?? ['box', 'maroon']; @endphp
            <div class="kpi">
                <div class="kpi-icon {{ $tone }}">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
                </div>
                <div class="kpi-label">{{ $label }}</div>
                <div class="kpi-value">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    {{-- Sales overview --}}
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Sales Overview</h2>
                <span class="panel-sub">Revenue by {{ $period === 'daily' ? 'day' : ($period === 'weekly' ? 'week' : 'month') }}</span>
            </div>
            <div class="seg">
                @foreach (['daily', 'weekly', 'monthly'] as $option)
                    <a class="{{ $period === $option ? 'on' : '' }}" href="{{ route('dashboard', ['period' => $option]) }}">{{ ucfirst($option) }}</a>
                @endforeach
            </div>
        </div>

        <div class="sales-chart">
            <canvas id="salesChart" aria-label="Sales chart" role="img"></canvas>
            @if (collect($chart)->sum() <= 0)
                <div class="chart-empty">
                    <strong>No sales yet</strong>
                    <span>Sales you record in Point of Sale will appear here.</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Bottom panels --}}
    <div class="grid3">
        <div class="panel">
            <div class="panel-head"><h2>Recent Transactions</h2></div>
            <table class="tbl">
                <thead><tr><th>Number</th><th>Customer</th><th class="r">Total</th></tr></thead>
                <tbody>
                @forelse ($recent as $sale)
                    <tr>
                        <td class="mono">{{ $sale->transaction_number }}</td>
                        <td>{{ $sale->customer_name }}</td>
                        <td class="r strong">₱{{ number_format($sale->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">No sales yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel">
            <div class="panel-head"><h2>Top-Selling Products</h2></div>
            @if ($top->count() > 0)
                <div class="top-chart"><canvas id="topChart" aria-label="Top-selling products" role="img"></canvas></div>
            @endif
            <table class="tbl">
                <thead><tr><th>Product</th><th class="r">Sold</th></tr></thead>
                <tbody>
                @forelse ($top as $item)
                    <tr>
                        <td><span class="dot" style="background: {{ $palette[$loop->index % count($palette)] }}"></span>{{ $item->product_name }}</td>
                        <td class="r strong">{{ $item->sold }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty">No sales yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel">
            <div class="panel-head"><h2>Low Stock Products</h2></div>
            <table class="tbl">
                <thead><tr><th>Product</th><th class="r">Stock</th></tr></thead>
                <tbody>
                @forelse ($lowStock as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td class="r">
                            <span class="badge {{ $product->stock_quantity <= 2 ? 'danger' : 'warn' }}">{{ $product->stock_quantity }} left</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty">No low stock products.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .dash { --maroon:#7a0a26; --maroon-dark:#4a0d1c; --gold:#C49A42; --ink:#2b1a20; --muted:#8a7d82; --line:#efe9ea; --surface:#fff; }
    .dash, .dash * { box-sizing: border-box; }
    .dash { color: var(--ink); }

    .dash-head { margin-bottom: 22px; }
    .dash-head h1 { margin: 0; font-size: 1.7rem; font-weight: 700; color: var(--maroon-dark); letter-spacing: -.01em; }
    .dash-head p { margin: 4px 0 0; color: var(--muted); font-size: .9rem; }

    /* KPI cards */
    .dash .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 20px; }
    .dash .kpi {
        background: var(--surface); border-radius: 16px; padding: 18px 20px;
        border: 1px solid var(--line); box-shadow: 0 1px 2px rgba(74,13,28,.04), 0 8px 24px rgba(74,13,28,.04);
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .dash .kpi:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(74,13,28,.06), 0 14px 30px rgba(74,13,28,.10); }
    .dash .kpi-icon { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; margin-bottom: 14px; }
    .dash .kpi-icon.maroon { background: rgba(122,10,38,.10); color: var(--maroon); }
    .dash .kpi-icon.gold   { background: rgba(196,154,66,.18); color: #9a7425; }
    .dash .kpi-icon.amber  { background: #fff4db; color: #b7791f; }
    .dash .kpi-icon.red    { background: #fde8ea; color: #c0293b; }
    .dash .kpi-label { font-size: .82rem; color: var(--muted); font-weight: 500; }
    .dash .kpi-value { margin-top: 4px; font-size: 1.55rem; font-weight: 700; color: var(--maroon-dark); letter-spacing: -.01em; white-space: nowrap; }

    /* Panels */
    .dash .panel {
        background: var(--surface); border-radius: 16px; padding: 22px;
        border: 1px solid var(--line); box-shadow: 0 1px 2px rgba(74,13,28,.04), 0 8px 24px rgba(74,13,28,.04);
        margin-bottom: 20px; min-width: 0;
    }
    .dash .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .dash .panel h2 { margin: 0; font-size: 1.05rem; font-weight: 600; color: var(--maroon-dark); }
    .dash .panel-sub { font-size: .8rem; color: var(--muted); }

    /* Segmented tabs */
    .dash .seg { display: inline-flex; background: #f6f1f2; padding: 4px; border-radius: 10px; gap: 2px; }
    .dash .seg a {
        padding: 6px 16px; border-radius: 8px; font-size: .85rem; font-weight: 500;
        color: #6b5a60; text-decoration: none; transition: all .15s ease;
    }
    .dash .seg a:hover { color: var(--maroon); }
    .dash .seg a.on { background: #fff; color: var(--maroon); font-weight: 600; box-shadow: 0 1px 3px rgba(74,13,28,.15); }

    .dash .sales-chart { position: relative; height: 300px; margin-top: 8px; }
    .dash .chart-empty {
        position: absolute; inset: 0 0 34px 0; display: flex; flex-direction: column;
        align-items: center; justify-content: center; gap: 4px; text-align: center; pointer-events: none; color: var(--maroon);
    }
    .dash .chart-empty strong { font-size: 1rem; }
    .dash .chart-empty span { font-size: .85rem; color: var(--muted); }
    .dash .top-chart { position: relative; height: 180px; margin: 4px 0 16px; }

    /* Layout */
    .dash .grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
    .dash .grid3 .panel { margin-bottom: 0; }
    @media (max-width: 1100px) { .dash .grid3 { grid-template-columns: 1fr; } }

    /* Tables */
    .dash .tbl { width: 100%; border-collapse: collapse; font-size: .88rem; }
    .dash .tbl th {
        text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em;
        color: var(--muted); font-weight: 600; padding: 0 8px 10px; border-bottom: 1px solid var(--line);
    }
    .dash .tbl td { padding: 12px 8px; border-bottom: 1px solid #f6f1f2; }
    .dash .tbl tbody tr:last-child td { border-bottom: 0; }
    .dash .tbl tbody tr:hover td { background: #fbf8f8; }
    .dash .tbl .r { text-align: right; }
    .dash .tbl .strong { font-weight: 600; color: var(--maroon-dark); }
    .dash .tbl .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; color: #6b5a60; }
    .dash .tbl .empty { text-align: center; color: var(--muted); padding: 24px 8px; }
    .dash .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 10px; }

    /* Badges */
    .dash .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: .75rem; font-weight: 600; }
    .dash .badge.warn   { background: #fff4db; color: #a86b00; }
    .dash .badge.danger { background: #fde8ea; color: #c0293b; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    var labels = @json(array_keys($chart));
    var values = @json(array_values($chart));
    var peso = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var hasSales = values.some(function (v) { return v > 0; });

    Chart.defaults.font.family = "'Poppins', 'Segoe UI', sans-serif";
    Chart.defaults.color = '#8a7d82';

    // Maroon bars, latest period highlighted in gold
    var last = values.length - 1;
    var colors = values.map(function (_, i) { return i === last ? '#C49A42' : '#7a0a26'; });

    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Sales',
                data: values,
                backgroundColor: colors,
                hoverBackgroundColor: colors.map(function (c) { return c === '#C49A42' ? '#d8ae56' : '#9b1235'; }),
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 44
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800, easing: 'easeOutQuart', delay: function (ctx) { return ctx.dataIndex * 70; } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#35091a',
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: { label: function (c) { return peso(c.parsed.y); } }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    suggestedMax: hasSales ? undefined : 100,
                    border: { display: false },
                    grid: { color: 'rgba(122,10,38,.07)' },
                    ticks: {
                        maxTicksLimit: 6,
                        callback: function (v) {
                            if (v >= 1000000) return '₱' + (v / 1000000) + 'M';
                            if (v >= 1000) return '₱' + (v / 1000) + 'k';
                            return '₱' + v;
                        }
                    }
                }
            }
        }
    });

    var top = document.getElementById('topChart');
    if (top) {
        new Chart(top, {
            type: 'doughnut',
            data: {
                labels: @json($top->pluck('product_name')),
                datasets: [{
                    data: @json($top->pluck('sold')),
                    backgroundColor: @json($palette),
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                animation: { animateRotate: true, duration: 1000 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#35091a',
                        padding: 10,
                        callbacks: { label: function (c) { return c.label + ': ' + c.parsed + ' sold'; } }
                    }
                }
            }
        });
    }
})();
</script>
@endsection
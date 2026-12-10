<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') - MELODYHUB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;display:flex;min-height:100vh;background:#F7F5F0;color:#333;font-family:Segoe UI,sans-serif}
/* ===== Sidebar ===== */
.side{width:240px;flex-shrink:0;position:sticky;top:0;height:100vh;display:flex;flex-direction:column;overflow-y:auto;
 background:#461624;color:#F3E5AB;padding:22px 14px 18px;font-family:Poppins,'Segoe UI',sans-serif}
.side::-webkit-scrollbar{width:0}
.side-logo{display:block;text-align:center;text-decoration:none;margin:0 4px 22px}
.side-logo img{width:168px;max-width:100%;height:auto;display:block;margin:0 auto;animation:logoFloat 6s ease-in-out infinite;filter:drop-shadow(0 6px 14px rgba(0,0,0,.35))}
.side-logo small{display:block;margin-top:6px;color:#D4AF37;font-size:6.5px;letter-spacing:.22em;text-transform:uppercase;opacity:.85}
.side-logo b{display:block;font-family:Georgia,serif;font-size:20px;color:#D4AF37}
.side-nav{display:flex;flex-direction:column;gap:3px}
.side-nav a{position:relative;display:flex;align-items:center;gap:14px;padding:11px 16px;border-radius:10px;color:#F3E5AB;text-decoration:none;font-size:14px;font-weight:400;
 transition:background .25s,transform .25s,color .25s,box-shadow .25s}
.side-nav a svg{width:20px;height:20px;flex-shrink:0;fill:none;stroke:#D4AF37;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;transition:transform .35s cubic-bezier(.3,1.6,.5,1),stroke .25s}
.side-nav a::before{content:'';position:absolute;left:-14px;top:50%;width:4px;height:0;border-radius:0 4px 4px 0;background:#D4AF37;transform:translateY(-50%);transition:height .3s}
.side-nav a:hover{background:rgba(212,175,55,.12);transform:translateX(5px)}
.side-nav a:hover svg{transform:scale(1.18) rotate(-8deg)}
.side-nav a:hover::before{height:55%}
.side-nav a.on{background:#800020;color:#fff;font-weight:500;box-shadow:0 6px 16px rgba(128,0,32,.45);animation:glow 3.2s ease-in-out infinite}
.side-nav a.on::before{height:100%}
.side-nav a.on svg{stroke:#D4AF37}
.side-nav a.on:hover{transform:translateX(3px)}
.side-out{margin-top:auto;padding-top:18px}
.side-out button{width:100%;padding:12px;border:0;border-radius:10px;background:#D4AF37;color:#461624;font:inherit;font-size:14px;font-weight:600;cursor:pointer;position:relative;overflow:hidden;
 transition:transform .2s,box-shadow .2s,background .2s}
.side-out button:hover{transform:translateY(-2px);background:#e2c04d;box-shadow:0 8px 18px rgba(0,0,0,.35)}
.side-out button:active{transform:translateY(0)}
.side-out button::after{content:'';position:absolute;top:0;left:-60%;width:40%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.55),transparent);transform:skewX(-20deg);animation:sweep 5s ease-in-out 2s infinite}
@keyframes logoFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
@keyframes glow{0%,100%{box-shadow:0 6px 16px rgba(128,0,32,.45)}50%{box-shadow:0 6px 22px rgba(212,175,55,.35)}}
@keyframes sweep{0%,60%{left:-60%}100%{left:130%}}
@media (prefers-reduced-motion:reduce){.side *,.side{animation:none!important;transition:none!important}}
.main{flex:1;min-width:0}
.top{position:relative;z-index:5;display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff;padding:12px 24px;box-shadow:0 3px 8px rgba(60,50,40,.28);font-family:Poppins,'Segoe UI',sans-serif}
.top-title{display:flex;align-items:center;gap:12px}
.top-title .bar{display:block;width:4px;height:36px;border-radius:4px;background:#D4AF37}
.top-title .t{font-size:20px;font-weight:600;color:#292329;line-height:1.25}
.top-title .d{font-size:11px;font-weight:300;color:#999;margin-top:2px}
.top-user{display:flex;align-items:center;gap:10px;padding:6px 18px 6px 8px;border-radius:999px;background:#F9F4ED;text-decoration:none}
.top-user .av{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:#F3E5AB}
.top-user .av svg{width:18px;height:18px;fill:none;stroke:#A5524A;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.top-user b{display:block;font-size:13px;font-weight:600;color:#292329;line-height:1.2}
.top-user small{display:block;font-size:11px;font-weight:300;color:#999}
.top form{display:inline}
button{border:0;border-radius:8px;background:#541C2B;color:#fff;padding:8px 14px;cursor:pointer}
.content{padding:24px}h1{font-family:Georgia,serif;color:#541C2B;margin:0 0 18px}h2{font-size:17px;margin:0 0 14px;color:#541C2B}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px}
.card{background:#fff;border-radius:14px;padding:18px;box-shadow:0 4px 14px rgba(0,0,0,.07);overflow-x:auto}
.card strong{display:block;font-size:26px;margin-top:6px;color:#541C2B}
.panels{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-top:14px}
.wide{margin-top:14px}.tabs a{margin-right:12px;color:#541C2B;text-decoration:none}.tabs a.on{font-weight:bold;border-bottom:3px solid #C49A42}
.chart{display:flex;align-items:flex-end;gap:8px;height:220px;margin-top:16px}
.bar{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;font-size:11px;white-space:nowrap}
.bar i{display:block;width:70%;background:#C49A42;border-radius:6px 6px 0 0}
table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:8px;border-bottom:1px solid #eee;font-size:14px}
.btn{display:inline-block;border-radius:8px;background:#541C2B;color:#fff;padding:8px 14px;text-decoration:none;font-size:14px}
.gold{background:#C49A42;color:#333}.red{background:#a3172f}
.bar-top{display:flex;justify-content:flex-end;margin-bottom:16px;align-items:center;gap:10px;flex-wrap:wrap}
.filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
input,select,textarea{padding:9px;border:1px solid #ccc;border-radius:8px;font:inherit;max-width:100%}
.form{max-width:640px}.form label{display:block;margin:12px 0 5px}.form input,.form select,.form textarea{width:100%}
.thumb{width:48px;height:48px;object-fit:cover;border-radius:8px}.big{max-width:200px;border-radius:10px;display:block}
.actions{white-space:nowrap}.actions form{display:inline}
.alert{padding:12px;border-radius:8px;margin-bottom:14px;background:#e5f4e6;color:#1d6b2a}.alert.bad{background:#fde8e8;color:#a3172f}
@media(max-width:700px){body{display:block}.side{width:100%;height:auto;position:static}.content{padding:14px}.top{padding:12px}}
</style>
</head>
<body>
<nav class="side">
    @php $site = \App\Models\Setting::pluck('value', 'key'); @endphp
    <a class="side-logo" href="{{ route('dashboard') }}" title="{{ $site['store_name'] ?? 'MELODYHUB' }}">
        @if (! empty($site['store_logo']))
            <img src="{{ asset('storage/' . $site['store_logo']) }}" alt="{{ $site['store_name'] ?? 'MELODYHUB' }}">
        @else
            <img src="{{ asset('images/sidebar-logo.png') }}" alt="MelodyHub">
            <small>Musical Instrument Management System</small>
        @endif
    </a>
    <div class="side-nav">
        <a style="--i:0" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}" href="{{ route('dashboard') }}"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>Dashboard</a>
        <a style="--i:1" class="{{ request()->routeIs('products.*') ? 'on' : '' }}" href="{{ route('products.index') }}"><svg viewBox="0 0 24 24"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>Products</a>
        @if (auth()->user()->isAdmin())
        <a style="--i:2" class="{{ request()->routeIs('categories.*') ? 'on' : '' }}" href="{{ route('categories.index') }}"><svg viewBox="0 0 24 24"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".6" fill="#D4AF37"/></svg>Categories</a>
        <a style="--i:2" class="{{ request()->routeIs('brands.*') ? 'on' : '' }}" href="{{ route('brands.index') }}"><svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.5 6 .9-4.4 4.3 1 6-5.3-2.8-5.3 2.8 1-6L3.3 9.4l6-.9z"/></svg>Brands</a>
        @endif
        <a style="--i:3" class="{{ request()->routeIs('inventory.*') ? 'on' : '' }}" href="{{ route('inventory.index') }}"><svg viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>Inventory</a>
        <a style="--i:4" class="{{ request()->routeIs('sales.create') ? 'on' : '' }}" href="{{ route('sales.create') }}"><svg viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>Point of Sale</a>
        <a style="--i:5" class="{{ request()->routeIs('sales.index', 'sales.show') ? 'on' : '' }}" href="{{ route('sales.index') }}"><svg viewBox="0 0 24 24"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>Transactions</a>
        <a style="--i:6" class="{{ request()->routeIs('customers.*') ? 'on' : '' }}" href="{{ route('customers.index') }}"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>Customers</a>
        @if (auth()->user()->isAdmin())
        <a style="--i:7" class="{{ request()->routeIs('suppliers.*') ? 'on' : '' }}" href="{{ route('suppliers.index') }}"><svg viewBox="0 0 24 24"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>Suppliers</a>
        @endif
        @if (auth()->user()->isAdmin())
        <a style="--i:8" class="{{ request()->routeIs('reports.*') ? 'on' : '' }}" href="{{ route('reports.index') }}"><svg viewBox="0 0 24 24"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>Reports</a>
        @endif
        @if (auth()->user()->isAdmin())
        <a style="--i:9" class="{{ request()->routeIs('users.*') ? 'on' : '' }}" href="{{ route('users.index') }}"><svg viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>Users</a>
        @endif
        @if (auth()->user()->isAdmin())
        <a style="--i:10" class="{{ request()->routeIs('settings.*') ? 'on' : '' }}" href="{{ route('settings.index') }}"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>Settings</a>
        @endif
    </div>
    <form class="side-out" method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Log out</button>
    </form>
</nav>
<div class="main">
    <header class="top">
        <div class="top-title">
            <i class="bar"></i>
            <div>
                <div class="t">{{ request()->routeIs('sales.index') ? 'Transactions' : (request()->routeIs('sales.create') ? 'Point of Sale' : trim($__env->yieldContent('title'))) }}</div>
                <div class="d" id="clock">{{ now()->format('l, F j, Y \\a\\t g:i:s A') }}</div>
            </div>
        </div>
        <a class="top-user" href="{{ route('profile.edit') }}" title="My Profile">
            <span class="av"><svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2.5"/><circle cx="12" cy="10" r="3"/><path d="M6.5 19c.6-2.6 2.8-4 5.5-4s4.9 1.4 5.5 4"/></svg></span>
            <span>
                <b>{{ auth()->user()->name }}</b>
                <small>{{ auth()->user()->isAdmin() ? 'Administrator' : ucfirst(auth()->user()->role) }}</small>
            </span>
        </a>
    </header>
    <script>
        (function () {
            const el = document.getElementById('clock');
            function tick() {
                const now = new Date();
                const o = {timeZone: 'Asia/Manila'};
                el.textContent = now.toLocaleDateString('en-US', {...o, weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'})
                    + ' at ' + now.toLocaleTimeString('en-US', {...o, hour: 'numeric', minute: '2-digit', second: '2-digit'});
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
    <main class="content">
        @if (session('success')) <div class="alert">{{ session('success') }}</div> @endif
        @if (session('error')) <div class="alert bad">{{ session('error') }}</div> @endif
        @if ($errors->any())
            <div class="alert bad">
                @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>

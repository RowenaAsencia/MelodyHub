<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - MELODYHUB</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;font-family:Poppins,'Segoe UI',sans-serif;color:#333;background:#4a0d1c}

.left{flex:1 1 0;min-width:0;min-height:100vh;position:relative;overflow:hidden;background:#f5efe4}
.left::before{content:'';position:absolute;inset:0;background:url('{{ asset('images/login-left.jpg') }}') center / cover no-repeat;animation:zoom 22s ease-in-out infinite alternate}
.left::after{content:'';position:absolute;inset:0;background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.35) 50%,transparent 65%);transform:translateX(-120%);animation:shine 7s ease-in-out 1.5s infinite}

.right{flex:1 1 0;min-width:0;position:relative;overflow:hidden;display:grid;place-items:center;padding:24px;
    background:linear-gradient(135deg,#7a1230 0%,#5a0f25 55%,#35091a 100%)}
.right::before,.right::after{content:'';position:absolute;border:1px solid rgba(196,154,66,.35);border-radius:50%;pointer-events:none}
.right::before{width:380px;height:380px;top:-170px;right:-90px;box-shadow:0 0 0 55px rgba(196,154,66,.05)}
.right::after{width:420px;height:420px;bottom:-230px;left:-120px;box-shadow:0 0 0 55px rgba(196,154,66,.05)}

/* Music staff lines */
.staff{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;gap:20px;pointer-events:none;transform:rotate(-8deg) scale(1.4)}
.staff span{display:block;height:1px;background:linear-gradient(90deg,transparent,rgba(196,154,66,.4) 25%,rgba(196,154,66,.4) 75%,transparent);background-size:200% 100%;animation:line 9s linear infinite}
.staff span:nth-child(2){animation-delay:-2s}.staff span:nth-child(3){animation-delay:-4s}
.staff span:nth-child(4){animation-delay:-6s}.staff span:nth-child(5){animation-delay:-8s}

.wrap{position:relative;z-index:2;width:100%;max-width:400px}
.wrap::before{content:'';position:absolute;left:0;right:0;top:-10px;height:30px;background:#C49A42;border-radius:22px 22px 0 0}
.card{position:relative;background:#fff;border-radius:22px;padding:36px 30px 32px;box-shadow:0 20px 50px rgba(0,0,0,.35)}
h1{margin:0;text-align:center;color:#7a0a26;font-size:24px;font-weight:600}
.sub{margin:4px 0 24px;text-align:center;color:#777;font-size:12px;font-weight:300}

label.f{display:block;margin:14px 0 6px;font-size:12px;font-weight:600;color:#222}
.input{position:relative}
.input input{width:100%;padding:13px 14px;border:1px solid transparent;border-radius:10px;background:#f7f1ea;font:inherit;font-size:13px;color:#333;outline:none}
.input input::-ms-reveal,.input input::-ms-clear{display:none}
.input input::-webkit-credentials-auto-fill-button{visibility:hidden;display:none!important;pointer-events:none}
.input input::placeholder{color:#9a9a9a;font-weight:300}
.input input:focus{border-color:#C49A42;background:#fff}
.eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:auto;margin:0;padding:6px 8px;background:none;border:0;color:#7a0a26;font:inherit;font-size:11px;font-weight:500;cursor:pointer}

.row{display:flex;justify-content:space-between;align-items:center;margin-top:16px;font-size:12px}
.row label{display:flex;align-items:center;gap:8px;color:#666;font-weight:300;cursor:pointer}
.row input[type=checkbox]{appearance:none;width:15px;height:15px;margin:0;border:1.5px solid #7a0a26;border-radius:3px;background:#fff;cursor:pointer}
.row input[type=checkbox]:checked{background:#7a0a26;box-shadow:inset 0 0 0 2px #fff}
.row a{color:#7a0a26;text-decoration:none;font-weight:400}.row a:hover{text-decoration:underline}

.btn{width:100%;margin-top:22px;padding:13px;border:0;border-radius:10px;background:#7a0a26;color:#fff;font:inherit;font-size:14px;font-weight:600;cursor:pointer;height:46px}
.btn:hover{background:#5f071d}
.error{margin:0 0 6px;padding:10px 12px;border-radius:8px;background:#fde8e8;color:#a3172f;font-size:12px;text-align:center}
.hint{display:none;margin-top:14px;padding:10px 12px;border-radius:8px;background:#f7f1ea;color:#555;font-size:12px;text-align:center}

/* Floating notes (made by the script below) */
.notes{position:absolute;inset:0;pointer-events:none;overflow:hidden;z-index:1}
.note{position:absolute;bottom:-70px;left:var(--x);color:var(--c);font-size:var(--s);opacity:0;text-shadow:0 0 14px var(--c);will-change:transform,opacity;animation:floatUp var(--d) linear var(--delay) infinite}
.note.pop{bottom:auto;top:var(--y);animation:pop 1.6s ease-out forwards}

/* Entrance animations */
.card{animation:rise .9s cubic-bezier(.2,.8,.2,1) both}
.wrap::before{animation:rise .9s cubic-bezier(.2,.8,.2,1) .15s both}
.card h1,.card .sub,.card label.f,.card .input,.card .row,.card .btn{animation:rise .7s ease both}
.card .sub{animation-delay:.15s}.card label.f:nth-of-type(1){animation-delay:.25s}.card .input:nth-of-type(1){animation-delay:.3s}
.card .input,.card .row{animation-delay:.4s}.card .btn{animation-delay:.55s}
.right::before{animation:drift 14s ease-in-out infinite alternate}
.right::after{animation:drift 17s ease-in-out infinite alternate-reverse}

.btn{position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s,background .2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(122,10,38,.35)}
.btn:active{transform:translateY(0)}
.btn::after{content:'';position:absolute;top:0;left:-60%;width:40%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.35),transparent);transform:skewX(-20deg);animation:sweep 4s ease-in-out 1.5s infinite}
.input input{transition:border-color .2s,box-shadow .2s,background .2s}
.input input:focus{box-shadow:0 0 0 4px rgba(196,154,66,.22)}
.error{animation:shake .5s}

/* Equalizer bars on the button while logging in */
.eq{display:none;justify-content:center;align-items:flex-end;gap:4px;height:18px}
.eq i{width:4px;background:#fff;border-radius:2px;animation:bar .8s ease-in-out infinite}
.eq i:nth-child(2){animation-delay:.15s}.eq i:nth-child(3){animation-delay:.3s}.eq i:nth-child(4){animation-delay:.45s}
.btn.loading .txt{display:none}
.btn.loading .eq{display:flex}
.btn.loading::after{display:none}

@keyframes rise{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
@keyframes zoom{from{transform:scale(1)}to{transform:scale(1.07)}}
@keyframes shine{0%{transform:translateX(-120%)}40%,100%{transform:translateX(120%)}}
@keyframes drift{from{transform:translate(0,0) scale(1)}to{transform:translate(-28px,22px) scale(1.08)}}
@keyframes line{from{background-position:200% 0}to{background-position:-200% 0}}
@keyframes floatUp{
  0%{transform:translate(0,0) rotate(var(--r));opacity:0}
  10%{opacity:var(--o)}
  25%{transform:translate(var(--w),-28vh) rotate(calc(var(--r)*-1))}
  50%{transform:translate(calc(var(--w)*-1),-56vh) rotate(var(--r))}
  75%{transform:translate(var(--w),-84vh) rotate(calc(var(--r)*-1))}
  90%{opacity:var(--o)}
  100%{transform:translate(0,-115vh) rotate(var(--r));opacity:0}
}
@keyframes pop{0%{transform:translate(0,0) scale(.4);opacity:0}20%{opacity:.95}100%{transform:translate(var(--w),-130px) scale(1.15) rotate(var(--r));opacity:0}}
@keyframes bar{0%,100%{height:4px}50%{height:18px}}
@keyframes sweep{0%,55%{left:-60%}100%{left:130%}}
@keyframes shake{0%,100%{transform:translateX(0)}20%{transform:translateX(-7px)}40%{transform:translateX(7px)}60%{transform:translateX(-4px)}80%{transform:translateX(4px)}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}.note{opacity:.2;bottom:auto;top:calc(var(--x)*.8)}}

@media(max-width:800px){.left{display:none}.right{min-height:100vh}}
</style>
</head>
<body>
<div class="left" role="img" aria-label="MelodyHub - Musical Instrument Management System"></div>

<div class="right">
    <div class="staff" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
    <div class="notes" id="notes" aria-hidden="true"></div>

    <div class="wrap">
        <form class="card" method="POST" action="{{ route('login') }}" id="login-form">
            @csrf
            <h1>Welcome Back</h1>
            <p class="sub">Login to Continue</p>

            @error('login') <div class="error">{{ $message }}</div> @enderror

            <label class="f" for="login">Username</label>
            <div class="input">
                <input type="text" id="login" name="login" value="{{ old('login') }}" placeholder="Username or Email" required autofocus>
            </div>

            <label class="f" for="password">Password</label>
            <div class="input">
                <input type="password" id="password" name="password" placeholder="Password" required style="padding-right:62px">
                <button type="button" class="eye" onclick="const p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password'; this.textContent = p.type === 'password' ? 'Show' : 'Hide'">Show</button>
            </div>

            <div class="row">
                <label><input type="checkbox" name="remember" value="1"> Remember me</label>
                <a href="#" onclick="document.getElementById('hint').style.display = 'block'; return false">Forgot password?</a>
            </div>

            <button type="submit" class="btn" id="submit">
                <span class="txt">Login</span>
                <span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            </button>
            <div class="hint" id="hint">Please ask an administrator to reset your password.</div>
        </form>
    </div>
</div>

<script>
(function () {
    var glyphs = ['\u266A', '\u266B', '\u2669', '\u266C', '\u266D', '\u266F', '\uD834\uDD1E'];
    var colors = ['#C49A42', '#e6c878', '#f3e3b8', '#d9b25a'];
    var layer  = document.getElementById('notes');
    var rand   = function (a, b) { return Math.random() * (b - a) + a; };

    function makeNote(extra) {
        var n = document.createElement('span');
        n.className = 'note' + (extra ? ' ' + extra : '');
        n.textContent = glyphs[Math.floor(Math.random() * glyphs.length)];
        n.style.setProperty('--s', rand(24, 56).toFixed(0) + 'px');
        n.style.setProperty('--c', colors[Math.floor(Math.random() * colors.length)]);
        n.style.setProperty('--o', rand(.3, .7).toFixed(2));
        n.style.setProperty('--w', rand(-55, 55).toFixed(0) + 'px');
        n.style.setProperty('--r', rand(-18, 18).toFixed(0) + 'deg');
        return n;
    }

    // Notes that float up and sway left and right
    for (var i = 0; i < 22; i++) {
        var n = makeNote();
        n.style.setProperty('--x', rand(2, 96).toFixed(1) + '%');
        n.style.setProperty('--d', rand(13, 26).toFixed(1) + 's');
        n.style.setProperty('--delay', (-rand(0, 26)).toFixed(1) + 's');
        layer.appendChild(n);
    }

    // A small note pops out every time you type
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var last = 0;
    document.querySelectorAll('#login, #password').forEach(function (el) {
        el.addEventListener('input', function () {
            var now = Date.now();
            if (reduce || now - last < 140) return;
            last = now;
            var r = el.getBoundingClientRect();
            var host = layer.getBoundingClientRect();
            var n = makeNote('pop');
            n.style.setProperty('--x', (r.left - host.left + rand(10, r.width - 10)).toFixed(0) + 'px');
            n.style.setProperty('--y', (r.top - host.top - 4).toFixed(0) + 'px');
            n.style.left = n.style.getPropertyValue('--x');
            n.style.setProperty('--o', '.95');
            n.style.setProperty('--s', rand(18, 30).toFixed(0) + 'px');
            layer.appendChild(n);
            setTimeout(function () { n.remove(); }, 1700);
        });
    });

    // Equalizer bars on the Login button while submitting
    document.getElementById('login-form').addEventListener('submit', function () {
        var b = document.getElementById('submit');
        setTimeout(function () { b.classList.add('loading'); b.disabled = true; }, 0);
    });
})();
</script>
</body>
</html>
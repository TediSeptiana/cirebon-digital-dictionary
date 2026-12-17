<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password — Kamus Cirebon</title>
<link rel="icon" type="image/png" href="{{ asset('images/kamus_logo.png') }}">
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#68786f;--line:#e2ebe3}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);font-family:"Trebuchet MS",Arial,sans-serif;color:var(--ink)}
.login{width:min(440px,100%);background:#fff;border:1px solid var(--line);border-radius:28px;padding:clamp(24px,6vw,40px);box-shadow:0 18px 50px #204c3518}
.logo{width:64px;height:64px;display:grid;place-items:center;background:var(--yellow);border-radius:20px;font-size:2rem;margin-bottom:20px}
.kicker{color:var(--green);font-weight:900;font-size:.85rem}h1{margin:7px 0;font-size:2rem;line-height:1.15}p{color:var(--muted);margin:0 0 24px}
label{display:block;font-size:.88rem;font-weight:800;margin:15px 0 7px}input{width:100%;padding:13px 14px;border:1px solid #d8e4da;border-radius:12px;font:inherit;outline-color:#8bc6a0}
button{width:100%;margin-top:22px;padding:14px;border:0;border-radius:13px;background:var(--green);color:#fff;font:inherit;font-weight:900;cursor:pointer}button:hover{background:var(--dark)}
.error{padding:11px 13px;background:#ffe5eb;color:#9b3348;border-radius:12px;margin:14px 0;font-size:.9rem}.success{padding:11px 13px;background:#e8f5e9;color:#2e7d32;border-radius:12px;margin:14px 0;font-size:.9rem}.back{display:block;text-align:center;margin-top:18px;color:var(--green);font-weight:800;text-decoration:none;font-size:.9rem}
</style>
</head>
<body>
<main class="login">
<div class="logo">🔐</div><div class="kicker">RESET PASSWORD</div><h1>Buat Password Baru</h1>
<p>Masukkan token, username, dan password baru Anda.</p>

@if ($errors->any())
    <div class="error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if (session('success'))
    <div class="success" role="alert">
        {{ session('success') }}
    </div>
@endif

<form method="POST" action="{{ route('admin.password.update') }}">
    @csrf
    <label for="username">Username</label>
    <input id="username" name="username" value="{{ old('username', $username) }}" autocomplete="username" required autofocus>
    
    <label for="token">Token Reset</label>
    <input id="token" name="token" value="{{ old('token', $token) }}" required>
    
    <label for="password">Password Baru</label>
    <input id="password" type="password" name="password" autocomplete="new-password" required>
    
    <label for="password_confirmation">Konfirmasi Password</label>
    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
    
    <button type="submit">Reset Password →</button>
</form>

<a class="back" href="{{ route('admin.login') }}">← Kembali ke login</a>
</main>
</body></html>

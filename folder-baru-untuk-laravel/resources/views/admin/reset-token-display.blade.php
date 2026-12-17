<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Token Reset — Kamus Cirebon</title>
<link rel="icon" type="image/png" href="{{ asset('images/kamus_logo.png') }}">
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#68786f;--line:#e2ebe3}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);font-family:"Trebuchet MS",Arial,sans-serif;color:var(--ink)}
.login{width:min(440px,100%);background:#fff;border:1px solid var(--line);border-radius:28px;padding:clamp(24px,6vw,40px);box-shadow:0 18px 50px #204c3518}
.logo{width:64px;height:64px;display:grid;place-items:center;background:var(--yellow);border-radius:20px;font-size:2rem;margin-bottom:20px}
.kicker{color:var(--green);font-weight:900;font-size:.85rem}h1{margin:7px 0;font-size:2rem;line-height:1.15}p{color:var(--muted);margin:0 0 24px}
.token-box{background:#f0f9f4;border:2px solid var(--green);border-radius:12px;padding:16px;margin:20px 0;word-break:break-all;font-family:monospace;font-size:.9rem;color:var(--dark)}
.info-box{background:#fff9e6;border:1px solid #ffd966;border-radius:12px;padding:14px;margin:16px 0;font-size:.88rem;color:#8b6914}
.back{display:block;text-align:center;margin-top:18px;color:var(--green);font-weight:800;text-decoration:none;font-size:.9rem}
</style>
</head>
<body>
<main class="login">
<div class="logo">🔐</div><div class="kicker">TOKEN RESET</div><h1>Token Berhasil Dibuat</h1>
<p>Gunakan token berikut untuk reset password Anda:</p>

<div class="token-box">{{ $token }}</div>

<div class="info-box">
    <strong>Username:</strong> {{ $username }}<br>
    <strong>Catatan:</strong> Token ini hanya berlaku selama 1 jam. Simpan token ini dengan aman.
</div>

<a class="back" href="{{ route('admin.password.reset', ['token' => $token, 'username' => $username]) }}" style="display:block;text-align:center;background:var(--green);color:#fff;padding:14px;border-radius:13px;font-weight:900;text-decoration:none;margin-top:20px;">Lanjut Reset Password →</a>

<a class="back" href="{{ route('admin.login') }}">← Kembali ke login</a>
</main>
</body></html>

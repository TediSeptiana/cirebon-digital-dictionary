    <?php
    declare(strict_types=1);

    session_start();
    require_once __DIR__ . '/../../config/database.php';

    if (isset($_SESSION['admin_id'])) {
        header('Location: dashboard.php');
        exit;
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $csrf = (string)($_POST['csrf_token'] ?? '');

        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
        } elseif ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: dashboard.php');
                exit;
            }
            $error = 'Username atau password salah.';
        }
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
    ?>
    <!doctype html>
    <html lang="id">
    <head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin — Kamus Cirebon</title>
    <style>
    :root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#68786f;--line:#e2ebe3}
    *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);font-family:"Trebuchet MS",Arial,sans-serif;color:var(--ink)}
    .login{width:min(440px,100%);background:#fff;border:1px solid var(--line);border-radius:28px;padding:clamp(24px,6vw,40px);box-shadow:0 18px 50px #204c3518}
    .logo{width:64px;height:64px;display:grid;place-items:center;background:var(--yellow);border-radius:20px;font-size:2rem;margin-bottom:20px}
    .kicker{color:var(--green);font-weight:900;font-size:.85rem}h1{margin:7px 0;font-size:2rem;line-height:1.15}p{color:var(--muted);margin:0 0 24px}
    label{display:block;font-size:.88rem;font-weight:800;margin:15px 0 7px}input{width:100%;padding:13px 14px;border:1px solid #d8e4da;border-radius:12px;font:inherit;outline-color:#8bc6a0}
    button{width:100%;margin-top:22px;padding:14px;border:0;border-radius:13px;background:var(--green);color:#fff;font:inherit;font-weight:900;cursor:pointer}button:hover{background:var(--dark)}
    .error{padding:11px 13px;background:#ffe5eb;color:#9b3348;border-radius:12px;margin:14px 0;font-size:.9rem}.back{display:block;text-align:center;margin-top:18px;color:var(--green);font-weight:800;text-decoration:none;font-size:.9rem}
    </style>
    </head>
    <body>
    <main class="login">
    <div class="logo">📚</div><div class="kicker">AREA PENGELOLA</div><h1>Halo, Admin!</h1>
    <p>Masuk untuk mengelola kosakata dan data Kamus Cirebon.</p>
    <?php if ($error !== ''): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <label for="username">Username</label><input id="username" name="username" autocomplete="username" required autofocus>
    <label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
    <button type="submit">Masuk ke Dashboard →</button>
    </form>
    <a class="back" href="../../index.php">← Kembali ke beranda</a>
    </main>
    </body></html>

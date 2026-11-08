<?php
declare(strict_types=1);

session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../../config/database.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['csrf_token'];
$flash = isset($_SESSION['flash']) ? (string)$_SESSION['flash'] : '';
unset($_SESSION['flash']);

$admin_id = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $current_password = (string)($_POST['current_password'] ?? '');
    $new_username = trim((string)($_POST['new_username'] ?? ''));
    $new_password = (string)($_POST['new_password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['flash'] = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif ($current_password === '') {
        $_SESSION['flash'] = 'Password saat ini wajib diisi untuk melakukan perubahan.';
    } else {
        try {
            // Ambil data admin saat ini
            $stmt = $pdo->prepare("SELECT username, password_hash FROM admin_users WHERE id = :id");
            $stmt->execute([':id' => $admin_id]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$admin || !password_verify($current_password, $admin['password_hash'])) {
                $_SESSION['flash'] = 'Password saat ini salah.';
            } else {
                $updates = [];
                $params = [':id' => $admin_id];

                // Cek perubahan username
                if ($new_username !== '' && $new_username !== $admin['username']) {
                    // Cek apakah username sudah dipakai orang lain
                    $checkUser = $pdo->prepare("SELECT id FROM admin_users WHERE username = :username AND id <> :id");
                    $checkUser->execute([':username' => $new_username, ':id' => $admin_id]);
                    if ($checkUser->fetch()) {
                        $_SESSION['flash'] = 'Username "' . $new_username . '" sudah digunakan oleh admin lain.';
                        header('Location: akun.php'); exit;
                    }
                    $updates[] = "username = :username";
                    $params[':username'] = $new_username;
                }

                // Cek perubahan password
                if ($new_password !== '') {
                    if (strlen($new_password) < 8) {
                        $_SESSION['flash'] = 'Password baru minimal 8 karakter.';
                        header('Location: akun.php'); exit;
                    }
                    if ($new_password !== $confirm_password) {
                        $_SESSION['flash'] = 'Konfirmasi password baru tidak cocok.';
                        header('Location: akun.php'); exit;
                    }
                    $updates[] = "password_hash = :password_hash";
                    $params[':password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
                }

                if (empty($updates)) {
                    $_SESSION['flash'] = 'Tidak ada perubahan yang disimpan.';
                } else {
                    $sql = "UPDATE admin_users SET " . implode(', ', $updates) . " WHERE id = :id";
                    $pdo->prepare($sql)->execute($params);
                    
                    if (isset($params[':username'])) {
                        $_SESSION['admin_username'] = $params[':username'];
                    }
                    $_SESSION['flash'] = 'Pengaturan akun berhasil diperbarui.';
                }
            }
        } catch (Throwable $ex) {
            error_log('Admin account update error: ' . $ex->getMessage());
            $_SESSION['flash'] = 'Terjadi kesalahan sistem saat menyimpan data.';
        }
    }
    header('Location: akun.php');
    exit;
}

// Ambil username saat ini untuk ditampilkan di form
$stmt = $pdo->prepare("SELECT username FROM admin_users WHERE id = :id");
$stmt->execute([':id' => $admin_id]);
$currentUser = $stmt->fetchColumn();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengaturan Akun — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb;--cream:#fffaf0}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:800px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}
.btn{border:0;border-radius:11px;padding:11px 15px;background:var(--green);color:white;font-weight:900;cursor:pointer;transition:opacity .2s; width:100%;}.btn:hover{opacity:0.9}
.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;margin-bottom:20px;padding:24px;}
.form-group{margin-bottom:16px;}
.form-group label{display:block;font-size:.9rem;font-weight:800;margin-bottom:6px;}
.form-control{width:100%;border:1px solid #d8e4da;border-radius:11px;padding:12px 14px;font:inherit;}
.form-help{display:block;font-size:.8rem;color:var(--muted);margin-top:6px;}
.flash{margin-bottom:15px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}}
</style>
</head>
<body><div class="layout">
<aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a>
<a href="kosakata.php"><span>📖</span>Kelola Kosakata</a>
<a href="tema.php"><span>🗂️</span>Kelola Tema</a>
<a href="validasi.php"><span>✓</span>Validasi Bahasa</a>
<a href="import.php"><span>⇧</span>Import CSV</a>
<div class="navlabel">Akun</div>
<nav class="nav">
  <a href="akun.php"><span>⚙️</span>Pengaturan Akun</a>
  <a href="logout.php"><span>↪</span>Keluar</a>
</nav>
<a class="active" href="akun.php"><span>⚙️</span>Pengaturan Akun</a>
<a href="logout.php"><span>↪</span>Keluar</a>
</nav>
</aside>
<div class="main">
<header class="topbar">
  <strong>Pengaturan Akun</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span class="user">Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span>
  </div>
</header>
<main class="content">
<section class="heading"><h1>Pengaturan Akun ⚙️</h1><p>Ubah username atau kata sandi Anda di sini.</p></section>

<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>

<section class="panel">
<form method="post">
  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
  
  <div class="form-group">
    <label>Username Saat Ini</label>
    <input type="text" class="form-control" value="<?= e($currentUser) ?>" disabled style="background:#f4f6f4; cursor:not-allowed;">
  </div>

  <hr style="border:0; border-top:1px solid var(--line); margin:24px 0;">

  <div class="form-group">
    <label>Password Saat Ini (Wajib Diisi)</label>
    <input type="password" name="current_password" class="form-control" required placeholder="Masukkan password Anda saat ini...">
    <span class="form-help">Diperlukan untuk memverifikasi bahwa ini benar-benar Anda.</span>
  </div>

  <div class="form-group">
    <label>Username Baru (Opsional)</label>
    <input type="text" name="new_username" class="form-control" placeholder="Biarkan kosong jika tidak ingin mengubah username">
  </div>

  <div class="form-group">
    <label>Password Baru (Opsional)</label>
    <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter">
    <span class="form-help">Biarkan kosong jika tidak ingin mengubah password.</span>
  </div>

  <div class="form-group">
    <label>Ulangi Password Baru</label>
    <input type="password" name="confirm_password" class="form-control" placeholder="Ketik ulang password baru">
  </div>

  <button type="submit" class="btn" style="margin-top:10px;">Simpan Perubahan</button>
</form>
</section>
</main></div></div></body></html>
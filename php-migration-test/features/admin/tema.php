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

// Proses POST (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    $id_tema = (int)($_POST['id_tema'] ?? 0);
    $nama_tema = trim((string)($_POST['nama_tema'] ?? ''));

    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['flash'] = 'Sesi formulir tidak valid.';
    } else {
        if ($action === 'create') {
            if ($nama_tema === '') {
                $_SESSION['flash'] = 'Nama tema wajib diisi.';
            } else {
                try {
                    $ins = $pdo->prepare("INSERT INTO tema (nama_tema) VALUES (:nama)");
                    $ins->execute([':nama' => $nama_tema]);
                    $_SESSION['flash'] = 'Tema baru berhasil ditambahkan.';
                } catch (PDOException $e) {
                    if ($e->getCode() === '23505') {
                        $_SESSION['flash'] = 'Gagal: Nama tema tersebut sudah ada.';
                    } else {
                        throw $e;
                    }
                }
            }
        } elseif ($action === 'update') {
            if ($nama_tema === '' || $id_tema <= 0) {
                $_SESSION['flash'] = 'Nama tema tidak boleh kosong.';
            } else {
                try {
                    $upd = $pdo->prepare("UPDATE tema SET nama_tema = :nama WHERE id_tema = :id");
                    $upd->execute([':nama' => $nama_tema, ':id' => $id_tema]);
                    $_SESSION['flash'] = 'Nama tema berhasil diperbarui.';
                } catch (PDOException $e) {
                    if ($e->getCode() === '23505') {
                        $_SESSION['flash'] = 'Gagal: Nama tema tersebut sudah ada.';
                    } else {
                        throw $e;
                    }
                }
            }
        } elseif ($action === 'delete') {
            if ($id_tema > 0) {
                try {
                    $del = $pdo->prepare("DELETE FROM tema WHERE id_tema = :id");
                    $del->execute([':id' => $id_tema]);
                    $_SESSION['flash'] = 'Tema berhasil dihapus.';
                } catch (PDOException $e) {
                    // Error 23503 = Foreign Key Violation (Tema masih dipakai oleh kosakata)
                    if ($e->getCode() === '23503') {
                        $_SESSION['flash'] = 'Gagal menghapus: Tema ini masih digunakan oleh beberapa kosakata. Pindahkan kosakata tersebut ke tema lain terlebih dahulu.';
                    } else {
                        throw $e;
                    }
                }
            }
        }
    }
    header('Location: tema.php');
    exit;
}

// Ambil data tema beserta jumlah kosakata yang memakainya
try {
    $stmt = $pdo->query("
        SELECT t.id_tema, t.nama_tema, COUNT(k.id_kandidat) AS jumlah_kata
        FROM tema t
        LEFT JOIN kosakata k ON k.id_tema = t.id_tema
        GROUP BY t.id_tema, t.nama_tema
        ORDER BY t.nama_tema ASC
    ");
    $themes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    http_response_code(500);
    error_log('Admin tema page error: ' . $ex->getMessage());
    exit('Gagal memuat data tema.');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Tema — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb;--cream:#fffaf0}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:1100px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}
.btn{border:0;border-radius:11px;padding:11px 15px;background:var(--green);color:white;font-weight:900;cursor:pointer;transition:opacity .2s}.btn:hover{opacity:0.9}.btn-danger{background:#e74c3c !important;color:white;}
.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;margin-bottom:20px}.panel-head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-head h2{margin:0;font-size:1.1rem}.panel-body{padding:20px}
.form-inline{display:flex;gap:10px;align-items:center;}.form-inline input{flex:1;border:1px solid #d8e4da;border-radius:11px;padding:11px 13px;font:inherit}
table{border-collapse:collapse;width:100%}th,td{text-align:left;padding:13px 20px;border-bottom:1px solid #edf1ed;font-size:.9rem}th{background:#fbfcfa;color:var(--muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}td form{display:flex;gap:8px;align-items:center;margin:0}td input{border:1px solid #d8e4da;border-radius:8px;padding:8px;font:inherit;font-size:.85rem;width:100%;max-width:300px;}
.badge{display:inline-block;padding:5px 9px;border-radius:999px;background:var(--mint);color:var(--green);font-weight:900;font-size:.76rem;}
.flash{margin-bottom:15px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}.form-inline{flex-direction:column;align-items:stretch;}.form-inline input{width:100%}}
</style>
</head>
<body><div class="layout">
<aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a><a href="kosakata.php"><span>📖</span>Kelola Kosakata</a><a class="active" href="tema.php"><span>🗂️</span>Kelola Tema</a><a href="validasi.php"><span>✓</span>Validasi Bahasa</a><a href="import.php"><span>⇧</span>Import CSV</a>
</nav><div class="navlabel">Akun</div><nav class="nav"><a href="logout.php"><span>↪</span>Keluar</a></nav>
</aside>
<div class="main">
<header class="topbar">
  <strong>Kelola Tema</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span class="user">Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span>
  </div>
</header>
<main class="content">
<section class="heading"><h1>Kelola Tema 🗂️</h1><p>Atur kategori atau tema untuk pengelompokan kosakata.</p></section>

<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>

<section class="panel">
  <div class="panel-head"><h2>➕ Tambah Tema Baru</h2></div>
  <div class="panel-body">
    <form method="post" class="form-inline">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="create">
      <input type="text" name="nama_tema" required placeholder="Nama tema baru (misal: Pertanian)">
      <button class="btn" type="submit">Tambah</button>
    </form>
  </div>
</section>

<section class="panel">
<div class="panel-head"><h2>Daftar Tema</h2><span class="badge"><?= count($themes) ?> Tema</span></div>
<div class="table-wrap" style="overflow-x:auto;">
<table>
<thead><tr><th>ID</th><th>Nama Tema</th><th>Jumlah Kosakata</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($themes as $t): ?>
<tr>
  <td><strong><?= $t['id_tema'] ?></strong></td>
  <td>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id_tema" value="<?= $t['id_tema'] ?>">
      <input type="text" name="nama_tema" value="<?= e($t['nama_tema']) ?>" required>
      <button class="btn" type="submit" style="padding:8px 12px;">Simpan</button>
    </form>
  </td>
  <td><?= number_format((int)$t['jumlah_kata'],0,',','.') ?> kata</td>
  <td>
    <form method="post" onsubmit="return confirm('Hapus tema ini? Pastikan tidak ada kosakata yang memakainya.');">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id_tema" value="<?= $t['id_tema'] ?>">
      <button class="btn btn-danger" type="submit" style="padding:8px 12px;">Hapus</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
</main></div></div></body></html>
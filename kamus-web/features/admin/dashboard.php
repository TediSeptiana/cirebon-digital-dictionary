<?php
declare(strict_types=1);

session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/../../config/database.php';

function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

try {
    // Hitung statistik
    $wordCount = (int)$pdo->query('SELECT COUNT(*) FROM kosakata')->fetchColumn();
    $themeCount = (int)$pdo->query('SELECT COUNT(*) FROM tema')->fetchColumn();
    $exampleCount = (int)$pdo->query('SELECT COUNT(*) FROM contoh')->fetchColumn();
    $validationCount = (int)$pdo->query('SELECT COUNT(*) FROM validasi')->fetchColumn();
    
    // Hitung yang belum divalidasi
    $pendingValidationCount = (int)$pdo->query("SELECT COUNT(*) FROM validasi WHERE status_validasi_bahasa = 'belum_divalidasi'")->fetchColumn();

    // Jika ada yang belum divalidasi, ambil 5 data tersebut. Jika tidak ada, ambil 5 kosakata terbaru.
    if ($pendingValidationCount > 0) {
        $tableTitle = "Butuh Validasi Segera";
        $tableStmt = $pdo->query("
            SELECT v.id_kandidat, k.lema_cirebon, k.konsep_indonesia, 'Belum Divalidasi' as status
            FROM validasi v
            JOIN kosakata k ON k.id_kandidat = v.id_kandidat
            WHERE v.status_validasi_bahasa = 'belum_divalidasi'
            ORDER BY v.id_kandidat ASC
            LIMIT 5
        ");
    } else {
        $tableTitle = "Kosakata Terbaru";
        // Karena tidak ada kolom created_at, kita urutkan berdasarkan ID terbesar (terbaru)
        $tableStmt = $pdo->query("
            SELECT k.id_kandidat, k.lema_cirebon, k.konsep_indonesia, COALESCE(t.nama_tema, 'Tanpa tema') as status
            FROM kosakata k
            LEFT JOIN tema t ON t.id_tema = k.id_tema
            ORDER BY k.id_kandidat DESC
            LIMIT 5
        ");
    }
    $tableData = $tableStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    http_response_code(500);
    error_log('Admin dashboard error: ' . $e->getMessage());
    exit('Gagal memuat dashboard. Pastikan tabel database tersedia.');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--blue:#dff3ff;--pink:#ffe5eb;--purple:#eee4ff}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:245px 1fr}.sidebar{background:var(--dark);color:#fff;padding:25px 17px}.brand{display:flex;align-items:center;gap:10px;font-size:1.1rem;font-weight:900;margin:0 7px 34px}.mark{width:43px;height:43px;background:var(--yellow);border-radius:14px;display:grid;place-items:center;font-size:1.45rem}.brand small{display:block;color:#cce2d7;font-size:.68rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:22px 10px 8px}.nav a{display:block;padding:12px 13px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c;color:#fff}.nav a span{display:inline-block;width:27px}
.main{min-width:0}.topbar{height:78px;background:#fff;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;padding:0 32px;gap:15px}.topbar strong{font-size:1.05rem}.user{font-size:.88rem;color:var(--muted)}.content{padding:30px 32px 50px;max-width:1400px;margin:auto}.welcome{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:25px 28px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:24px}.welcome h1{margin:0 0 5px;font-size:clamp(1.7rem,3vw,2.4rem)}.welcome p{margin:0;color:#5e7368}.welcome .emoji{font-size:3.6rem}
.alert{background:#fff7dd;border:1px solid #f2e3a6;border-radius:16px;padding:18px 22px;display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:24px;box-shadow:0 4px 12px rgba(242,227,166,0.3);}
.alert-text{display:flex;align-items:center;gap:15px;}.alert-icon{font-size:2rem;}.alert strong{display:block;font-size:1.1rem;color:#745600;}.alert p{margin:4px 0 0;color:#8a6b1a;font-size:.9rem;}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:26px}.stat{padding:20px;border:1px solid var(--line);background:#fff;border-radius:19px;min-width:0}.stat-top{display:flex;justify-content:space-between;align-items:center;gap:8px;color:var(--muted);font-size:.88rem;font-weight:800}.stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:14px;font-size:1.35rem;background:var(--mint)}.stat:nth-child(2) .stat-icon{background:#fff0bf}.stat:nth-child(3) .stat-icon{background:var(--blue)}.stat:nth-child(4) .stat-icon{background:var(--purple)}.stat strong{display:block;font-size:2rem;line-height:1.2;margin-top:12px}.stat small{color:var(--muted)}
.panel{background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden}.panel-head{display:flex;justify-content:space-between;align-items:center;padding:20px 22px;border-bottom:1px solid var(--line);gap:10px}.panel-head h2{font-size:1.1rem;margin:0}.panel-head small{color:var(--muted)}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:650px}th,td{text-align:left;padding:14px 18px;border-bottom:1px solid #edf1ed;font-size:.9rem}th{background:#fbfcfa;color:var(--muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}td strong{display:block}td small{color:var(--muted)}.pill{display:inline-block;padding:5px 9px;background:var(--mint);color:var(--green);border-radius:999px;font-size:.76rem;font-weight:900}.pill.warning{background:#fff0bf;color:#8c6100;}.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}.action{background:#fff;border:1px solid var(--line);border-radius:14px;padding:13px 16px;font-weight:900}.action:hover{border-color:#9ccab0;background:#f7fff8}.action.primary{background:var(--green);color:#fff;border-color:var(--green)}
@media(max-width:1000px){.layout{grid-template-columns:205px 1fr}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.content{padding:24px 20px}.topbar{padding:0 20px}}
@media(max-width:650px){.layout{display:block}.sidebar{padding:12px 14px}.brand{margin:0 5px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:5px}.nav a{white-space:nowrap;padding:10px}.topbar{height:auto;padding:15px 16px;flex-direction:column;align-items:flex-start;gap:8px;}.content{padding:18px 14px 35px}.welcome{padding:20px}.welcome .emoji{display:none}.stats{gap:10px}.stat{padding:14px}.stat strong{font-size:1.6rem}.stat-top{font-size:.78rem}.panel-head{padding:16px}.alert{flex-direction:column;align-items:flex-start;}}
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div>
<nav class="nav">
<a class="active" href="dashboard.php"><span>▦</span>Dashboard</a>
<a href="kosakata.php"><span>📖</span>Kelola Kosakata</a>
<a href="validasi.php"><span>✓</span>Validasi Bahasa</a>
<a href="import.php"><span>⇧</span>Import CSV</a>
</nav>
<div class="navlabel">Akun</div>
<nav class="nav"><a href="logout.php?token=<?= e($_SESSION['csrf_token'] ?? '') ?>"><span>↪</span>Keluar</a></nav>
</aside>
<div class="main">
<header class="topbar">
  <strong>Dashboard</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span class="user">Masuk sebagai <b><?= e((string)($_SESSION['admin_username'] ?? 'Admin')) ?></b></span>
  </div>
</header>
<main class="content">
<section class="welcome"><div><h1>Halo, <?= e((string)($_SESSION['admin_username'] ?? 'Admin')) ?>! 👋</h1><p>Ringkasan data Kamus Cirebon ada di sini.</p></div><div class="emoji">🎉</div></section>

<?php if ($pendingValidationCount > 0): ?>
<!-- NOTIFIKASI TUGAS -->
<div class="alert">
  <div class="alert-text">
    <span class="alert-icon">⚠️</span>
    <div>
      <strong>Ada <?= number_format($pendingValidationCount,0,',','.') ?> kata yang belum divalidasi!</strong>
      <p>Silakan periksa data tersebut agar bisa segera digunakan oleh pengunjung website.</p>
    </div>
  </div>
  <a href="validasi.php?status=belum_divalidasi" class="action primary" style="padding:10px 16px; white-space:nowrap;">Periksa Sekarang →</a>
</div>
<?php endif; ?>

<section class="stats">
<div class="stat"><div class="stat-top"><span>Total Kosakata</span><span class="stat-icon">📖</span></div><strong><?= number_format($wordCount,0,',','.') ?></strong><small>Data kosakata tersimpan</small></div>
<div class="stat"><div class="stat-top"><span>Total Tema</span><span class="stat-icon">🗂️</span></div><strong><?= number_format($themeCount,0,',','.') ?></strong><small>Kategori kamus</small></div>
<div class="stat"><div class="stat-top"><span>Contoh Kalimat</span><span class="stat-icon">💬</span></div><strong><?= number_format($exampleCount,0,',','.') ?></strong><small>Contoh penggunaan</small></div>
<div class="stat"><div class="stat-top"><span>Data Validasi</span><span class="stat-icon">✅</span></div><strong><?= number_format($validationCount,0,',','.') ?></strong><small>Baris validasi tersimpan</small></div>
</section>

<section class="panel">
<div class="panel-head">
  <div><h2><?= e($tableTitle) ?></h2><small>Menampilkan maksimal 5 data teratas</small></div>
  <span class="pill <?= $pendingValidationCount > 0 ? 'warning' : '' ?>">Aksi Cepat</span>
</div>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Lema Cirebon</th><th>Konsep Indonesia</th><th>Status / Tema</th></tr></thead><tbody>
<?php foreach ($tableData as $row): ?>
<tr>
  <td><?= e((string)$row['id_kandidat']) ?></td>
  <td><strong><?= e((string)$row['lema_cirebon']) ?></strong></td>
  <td><?= e((string)$row['konsep_indonesia']) ?></td>
  <td><?= e((string)$row['status']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$tableData): ?><tr><td colspan="4" style="text-align:center;">Belum ada data kosakata.</td></tr><?php endif; ?>
</tbody></table></div>
</section>

<div class="actions">
  <a class="action primary" href="kosakata.php">📖 Kelola kosakata →</a>
  <a class="action" href="validasi.php">✓ Periksa validasi</a>
  <a class="action" href="import.php">⇧ Import CSV</a>
</div>

</main></div></div>
</body></html>
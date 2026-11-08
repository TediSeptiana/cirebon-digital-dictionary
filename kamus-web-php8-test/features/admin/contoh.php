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

$id_kandidat = trim((string)($_GET['id'] ?? ''));
if ($id_kandidat === '') {
    header('Location: kosakata.php');
    exit;
}

try {
    // Ambil info kosakata
    $stmtKata = $pdo->prepare("SELECT lema_cirebon, konsep_indonesia FROM kosakata WHERE id_kandidat = :id");
    $stmtKata->execute([':id' => $id_kandidat]);
    $kata = $stmtKata->fetch(PDO::FETCH_ASSOC);
    
    if (!$kata) {
        $_SESSION['flash'] = 'Kosakata tidak ditemukan.';
        header('Location: kosakata.php');
        exit;
    }

    // Proses POST (Create, Update, Delete)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        $action = (string)($_POST['action'] ?? '');
        $id_contoh = (int)($_POST['id_contoh'] ?? 0);

        if (!hash_equals($csrfToken, $postedToken)) {
            $_SESSION['flash'] = 'Sesi formulir tidak valid.';
        } else {
            if ($action === 'create') {
                $contoh_crb = trim((string)($_POST['contoh_cirebon'] ?? ''));
                $terjemahan = trim((string)($_POST['terjemahan_contoh'] ?? ''));
                $status = trim((string)($_POST['status_contoh'] ?? ''));

                if ($contoh_crb === '') {
                    $_SESSION['flash'] = 'Teks contoh Cirebon wajib diisi.';
                } else {
                    $ins = $pdo->prepare("INSERT INTO contoh (id_kandidat, contoh_cirebon, terjemahan_contoh, status_contoh) VALUES (:id, :crb, :terj, :stat)");
                    $ins->execute([':id' => $id_kandidat, ':crb' => $contoh_crb, ':terj' => $terjemahan, ':stat' => $status]);
                    $_SESSION['flash'] = 'Contoh kalimat berhasil ditambahkan.';
                }
            } elseif ($action === 'update') {
                $contoh_crb = trim((string)($_POST['contoh_cirebon'] ?? ''));
                $terjemahan = trim((string)($_POST['terjemahan_contoh'] ?? ''));
                $status = trim((string)($_POST['status_contoh'] ?? ''));

                if ($contoh_crb === '' || $id_contoh <= 0) {
                    $_SESSION['flash'] = 'Teks contoh Cirebon wajib diisi.';
                } else {
                    $upd = $pdo->prepare("UPDATE contoh SET contoh_cirebon = :crb, terjemahan_contoh = :terj, status_contoh = :stat WHERE id_contoh = :id_contoh AND id_kandidat = :id_kandidat");
                    $upd->execute([':crb' => $contoh_crb, ':terj' => $terjemahan, ':stat' => $status, ':id_contoh' => $id_contoh, ':id_kandidat' => $id_kandidat]);
                    $_SESSION['flash'] = 'Contoh kalimat berhasil diperbarui.';
                }
            } elseif ($action === 'delete') {
                if ($id_contoh > 0) {
                    $del = $pdo->prepare("DELETE FROM contoh WHERE id_contoh = :id_contoh AND id_kandidat = :id_kandidat");
                    $del->execute([':id_contoh' => $id_contoh, ':id_kandidat' => $id_kandidat]);
                    $_SESSION['flash'] = 'Contoh kalimat berhasil dihapus.';
                }
            }
        }
        header('Location: contoh.php?id=' . urlencode($id_kandidat));
        exit;
    }

    // Ambil semua contoh untuk kata ini
    $stmtContoh = $pdo->prepare("SELECT * FROM contoh WHERE id_kandidat = :id ORDER BY id_contoh ASC");
    $stmtContoh->execute([':id' => $id_kandidat]);
    $contohs = $stmtContoh->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $ex) {
    http_response_code(500);
    error_log('Admin contoh page error: ' . $ex->getMessage());
    exit('Gagal memuat data contoh kalimat.');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Contoh Kalimat — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb;--blue:#dff3ff}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:1100px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}.btn{display:inline-block;border:0;border-radius:11px;padding:11px 15px;background:var(--green);color:white;font-weight:900;cursor:pointer;transition:opacity .2s}.btn:hover{opacity:0.9}.btn-secondary{background:#fff;border:1px solid var(--line);color:var(--ink)}.btn-danger{background:#e74c3c}.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;margin-bottom:20px}.panel-head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-head h2{margin:0;font-size:1.1rem}.panel-body{padding:20px}.form-group{margin-bottom:15px}.form-group label{display:block;font-size:.88rem;font-weight:800;margin-bottom:6px}.form-control{width:100%;border:1px solid #d8e4da;border-radius:11px;padding:11px 13px;font:inherit}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:15px;}.list-item{border-bottom:1px solid var(--line);padding:20px}.list-item:last-child{border-bottom:0}.list-item .crb{font-size:1.1rem;font-weight:800;margin:0 0 5px}.list-item .idn{color:var(--muted);margin:0;font-size:.95rem}.flash{margin-bottom:15px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}.empty{text-align:center;padding:35px;color:var(--muted)}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}.form-row{grid-template-columns:1fr}}
</style>
</head>
<body><div class="layout">
<aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a><a class="active" href="kosakata.php"><span>📖</span>Kelola Kosakata</a><a href="validasi.php"><span>✓</span>Validasi Bahasa</a><a href="import.php"><span>⇧</span>Import CSV</a>
</nav><div class="navlabel">Akun</div><nav class="nav"><a href="logout.php"><span>↪</span>Keluar</a></nav>
</aside>
<div class="main">
<header class="topbar"><strong>Kelola Contoh Kalimat</strong><span class="user">Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span></header>
<main class="content">
<section class="heading">
  <h1>Contoh Kalimat 💬</h1>
  <p>Untuk kata: <b><?= e($kata['lema_cirebon']) ?></b> (<?= e($kata['konsep_indonesia']) ?>)</p>
</section>

<a href="kosakata.php" class="btn btn-secondary" style="margin-bottom:15px; display:inline-block;">← Kembali ke Kosakata</a>

<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>

<!-- FORM TAMBAH CONTOH -->
<section class="panel">
  <div class="panel-head"><h2>➕ Tambah Contoh Kalimat Baru</h2></div>
  <div class="panel-body">
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="create">
      
      <div class="form-group">
        <label>Contoh dalam Bahasa Cirebon</label>
        <input type="text" name="contoh_cirebon" required placeholder="Gunakan -- atau == sebagai pengganti kata..." class="form-control">
        <small style="color:var(--muted); display:block; margin-top:5px;">Tip: Gunakan <code>--</code> jika Anda ingin sistem otomatis menyisipkan lema kata di tengah kalimat.</small>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label>Terjemahan Bahasa Indonesia</label>
          <input type="text" name="terjemahan_contoh" class="form-control">
        </div>
        <div class="form-group">
          <label>Status Contoh (Opsional)</label>
          <input type="text" name="status_contoh" placeholder="misal: valid / revisi" class="form-control">
        </div>
      </div>
      
      <button type="submit" class="btn">Tambah Contoh →</button>
    </form>
  </div>
</section>

<!-- DAFTAR CONTOH -->
<section class="panel">
  <div class="panel-head"><h2>Daftar Contoh Kalimat</h2><span style="font-size:.85rem;font-weight:800;color:var(--muted);"><?= count($contohs) ?> data</span></div>
  <?php if (!$contohs): ?>
    <div class="empty">Belum ada contoh kalimat untuk kata ini.</div>
  <?php else: ?>
    <?php foreach ($contohs as $c): ?>
      <div class="list-item">
        <form method="post" style="display:grid; grid-template-columns: 1fr 1fr auto; gap:15px; align-items:end;">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id_contoh" value="<?= $c['id_contoh'] ?>">
          
          <div class="form-group" style="margin:0;">
            <label>Contoh Cirebon</label>
            <input type="text" name="contoh_cirebon" value="<?= e($c['contoh_cirebon']) ?>" required class="form-control" style="font-weight:800;">
          </div>
          <div class="form-group" style="margin:0;">
            <label>Terjemahan Indonesia</label>
            <input type="text" name="terjemahan_contoh" value="<?= e($c['terjemahan_contoh']) ?>" class="form-control">
          </div>
          <div class="form-group" style="margin:0;">
            <label>Status</label>
            <input type="text" name="status_contoh" value="<?= e($c['status_contoh']) ?>" class="form-control" style="width:100px;">
          </div>
          
          <div style="display:flex; gap:8px; margin-top:10px;">
            <button type="submit" class="btn">Simpan Edit</button>
            <button type="submit" name="action" value="delete" onclick="return confirm('Hapus contoh kalimat ini?');" class="btn btn-danger">Hapus</button>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

</main></div></div></body></html>   
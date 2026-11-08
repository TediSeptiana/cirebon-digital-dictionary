<?php
declare(strict_types=1);

session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../../config/database.php';

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;
$allowedStatuses = ['belum_divalidasi', 'valid', 'perlu_perbaikan', 'ditolak'];

try {
    // Inspect the actual columns to show a helpful message if the schema differs.
    $columnsStmt = $pdo->query("
        SELECT column_name
        FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = 'validasi'
    ");
    $validationColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$validationColumns) {
        throw new RuntimeException("Tabel validasi tidak ditemukan pada schema aktif.");
    }

    $required = ['id_kandidat', 'status_validasi_bahasa'];
    $missing = array_values(array_diff($required, $validationColumns));
    if ($missing) {
        throw new RuntimeException("Kolom tabel validasi tidak sesuai. Kolom yang dibutuhkan: " . implode(', ', $missing));
    }

    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = "(k.id_kandidat ILIKE :q1 OR k.lema_cirebon ILIKE :q2 OR k.konsep_indonesia ILIKE :q3)";
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
        $params[':q3'] = '%' . $q . '%';
    }
    
    // Perbaikan Filter: Spesifik per status
    if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
        $where[] = "v.status_validasi_bahasa = :status";
        $params[':status'] = $statusFilter;
    }
    
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM validasi v
        LEFT JOIN kosakata k ON k.id_kandidat = v.id_kandidat
        $whereSql
    ");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));

    $selectOptional = [];
    foreach (['catatan','qc_score','qc_status_detail'] as $column) {
        if (in_array($column, $validationColumns, true)) {
            $selectOptional[] = "v.$column";
        } else {
            $selectOptional[] = "NULL AS $column";
        }
    }

    $sql = "
        SELECT v.id_kandidat, v.status_validasi_bahasa,
               COALESCE(
                   (SELECT c.status_contoh
                    FROM contoh c
                    WHERE c.id_kandidat = v.id_kandidat
                    ORDER BY c.id_contoh
                    LIMIT 1),
                   '—'
               ) AS status_contoh,
               " . implode(', ', $selectOptional) . ",
               k.lema_cirebon, k.konsep_indonesia, k.makna
        FROM validasi v
        LEFT JOIN kosakata k ON k.id_kandidat = v.id_kandidat
        $whereSql
        ORDER BY
          CASE WHEN v.status_validasi_bahasa = 'belum_divalidasi' THEN 0 ELSE 1 END,
          v.id_kandidat
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalPending = (int)$pdo->query("SELECT COUNT(*) FROM validasi WHERE status_validasi_bahasa = 'belum_divalidasi'")->fetchColumn();
} catch (Throwable $ex) {
    http_response_code(500);
    error_log('Validation page error: ' . $ex->getMessage());
    $pageError = 'Halaman validasi belum bisa memuat data karena masalah pada server. Silakan coba beberapa saat lagi atau hubungi administrator.';
    $rows = [];
    $total = 0;
    $totalPages = 1;
    $totalPending = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($pageError)) {
    $id = trim((string)($_POST['id_kandidat'] ?? ''));
    $newStatus = trim((string)($_POST['status_validasi_bahasa'] ?? ''));
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        $_SESSION['flash'] = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif ($id === '' || !in_array($newStatus, $allowedStatuses, true)) {
        $_SESSION['flash'] = 'Data validasi tidak valid.';
    } else {
        try {
            $update = $pdo->prepare("UPDATE validasi SET status_validasi_bahasa = :status WHERE id_kandidat = :id");
            $update->execute([':status' => $newStatus, ':id' => $id]);
            $_SESSION['flash'] = $update->rowCount() ? 'Status validasi berhasil diperbarui.' : 'Tidak ada perubahan status.';
        } catch (Throwable $ex) {
            error_log('Validation update error: ' . $ex->getMessage());
            $_SESSION['flash'] = 'Gagal memperbarui status. Periksa struktur tabel validasi.';
        }
    }
    $redirect = 'validasi.php';
    if ($q !== '') $redirect .= '?q=' . rawurlencode($q);
    header('Location: ' . $redirect);
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$flash = (string)($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);
function statusLabel(string $status): string {
    switch ($status) {
        case 'belum_divalidasi': return 'Belum divalidasi';
        case 'valid': return 'Valid';
        case 'perlu_perbaikan': return 'Perlu perbaikan';
        case 'ditolak': return 'Ditolak';
        default: return $status !== '' ? $status : 'Belum diisi';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Validasi Bahasa — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb;--blue:#dff3ff;--cream:#fffaf0}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:white;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:1400px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}.stats{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}.stat{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px 20px;min-width:190px}.stat small{display:block;color:var(--muted);font-weight:800}.stat strong{display:block;font-size:1.7rem;margin-top:3px}.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden}.panel-head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-head h2{margin:0;font-size:1.1rem}.toolbar{display:flex;gap:8px;flex-wrap:wrap;padding:16px 20px;border-bottom:1px solid var(--line)}.toolbar input,.toolbar select{border:1px solid #d8e4da;border-radius:11px;padding:10px 12px;font:inherit;background:#fff}.toolbar input{flex:1;min-width:190px}.btn{border:0;border-radius:11px;padding:10px 14px;background:var(--green);color:white;font-weight:900;cursor:pointer}.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:900px}th,td{text-align:left;padding:13px 15px;border-bottom:1px solid #edf1ed;font-size:.87rem;vertical-align:top}th{background:#fbfcfa;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.5px}td strong{display:block}td small{color:var(--muted)}.status{display:inline-block;border-radius:999px;background:#fff0bf;color:#765700;padding:5px 9px;font-weight:900;font-size:.75rem}.status.good{background:var(--mint);color:var(--green)}.status.bad{background:var(--pink);color:#9b3348}.inline-form{display:flex;gap:6px;align-items:center;min-width:205px}.inline-form select{min-width:135px;border:1px solid #d8e4da;border-radius:9px;padding:7px;background:#fff}.inline-form button{border:0;border-radius:9px;background:var(--green);color:white;padding:8px 10px;font-weight:800;cursor:pointer}.flash{margin-bottom:16px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}.error{background:var(--pink);color:#9b3348;padding:16px;border-radius:14px}.pagination{display:flex;justify-content:center;gap:10px;padding:20px}.pagination a{border:1px solid var(--line);border-radius:10px;padding:8px 12px;color:var(--green);font-weight:900}.empty{text-align:center;padding:35px;color:var(--muted)}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}}
</style>
</head>
<body><div class="layout">
<aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a><a href="kosakata.php"><span>📖</span>Kelola Kosakata</a><a class="active" href="validasi.php"><span>✓</span>Validasi Bahasa</a><a href="import.php"><span>⇧</span>Import CSV</a>
</nav><div class="navlabel">Akun</div><nav class="nav"><a href="logout.php"><span>↪</span>Keluar</a></nav>
</aside>
<div class="main">
<header class="topbar">
  <strong>Validasi Bahasa</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span class="user">Admin: <b><?= e((string)($_SESSION['admin_username'] ?? 'Admin')) ?></b></span>
  </div>
</header>
<main class="content">
<section class="heading"><h1>Periksa kosakata ✨</h1><p>Tinjau status validasi bahasa dan perbarui statusnya langsung dari panel admin.</p></section>
<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>
<?php if (isset($pageError)): ?>
<div class="error"><strong>Halaman validasi belum bisa memuat data.</strong><br><?= e($pageError) ?><br><br>Pastikan nama kolom tabel <code>validasi</code> sesuai dengan struktur database proyek.</div>
<?php else: ?>
<div class="stats"><div class="stat"><small>Total data validasi</small><strong><?= number_format($total,0,',','.') ?></strong></div><div class="stat"><small>Belum divalidasi (semua data)</small><strong><?= number_format($totalPending,0,',','.') ?></strong></div></div>
<section class="panel">
<div class="panel-head"><h2>Daftar validasi</h2><small>Halaman <?= $page ?> dari <?= $totalPages ?></small></div>
<form class="toolbar" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari ID, lema Cirebon, atau konsep Indonesia">
  <select name="status">
    <option value="">Semua status</option>
    <option value="belum_divalidasi" <?= $statusFilter==='belum_divalidasi'?'selected':'' ?>>Belum divalidasi</option>
    <option value="valid" <?= $statusFilter==='valid'?'selected':'' ?>>Valid</option>
    <option value="perlu_perbaikan" <?= $statusFilter==='perlu_perbaikan'?'selected':'' ?>>Perlu Perbaikan</option>
    <option value="ditolak" <?= $statusFilter==='ditolak'?'selected':'' ?>>Ditolak</option>
  </select>
  <button class="btn" type="submit">Filter</button>
</form>
<?php if (!$rows): ?><div class="empty">Tidak ada data yang cocok dengan filter.</div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Kosakata</th><th>Makna</th><th>Status bahasa</th><th>Status contoh</th><th>Catatan / QC</th><th>Ubah status</th></tr></thead><tbody>
<?php foreach ($rows as $row): $st=(string)$row['status_validasi_bahasa']; ?>
<tr>
<td><?= e((string)$row['id_kandidat']) ?></td>
<td><strong><?= e((string)($row['lema_cirebon'] ?? '—')) ?></strong><small><?= e((string)($row['konsep_indonesia'] ?? '')) ?></small></td>
<td><?= e((string)($row['makna'] ?? '—')) ?></td>
<td><span class="status <?= $st==='valid'?'good':($st==='ditolak'?'bad':'') ?>"><?= e(statusLabel($st)) ?></span></td>
<td><?= e((string)($row['status_contoh'] ?? '—')) ?></td>
<td><?= e((string)($row['catatan'] ?? '—')) ?><?php if ($row['qc_score'] !== null): ?><br><small>QC: <?= e((string)$row['qc_score']) ?> · <?= e((string)($row['qc_status_detail'] ?? '')) ?></small><?php endif; ?></td>
<td><form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_kandidat" value="<?= e((string)$row['id_kandidat']) ?>"><select name="status_validasi_bahasa" aria-label="Status validasi"><option value="belum_divalidasi" <?= $st==='belum_divalidasi'?'selected':'' ?>>Belum divalidasi</option><option value="valid" <?= $st==='valid'?'selected':'' ?>>Valid</option><option value="perlu_perbaikan" <?= $st==='perlu_perbaikan'?'selected':'' ?>>Perlu perbaikan</option><option value="ditolak" <?= $st==='ditolak'?'selected':'' ?>>Ditolak</option></select><button type="submit">Simpan</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($totalPages>1): ?><nav class="pagination"><?php if($page>1): ?><a href="?<?= http_build_query(['q'=>$q,'status'=>$statusFilter,'page'=>$page-1]) ?>">← Sebelumnya</a><?php endif; ?><?php if($page<$totalPages): ?><a href="?<?= http_build_query(['q'=>$q,'status'=>$statusFilter,'page'=>$page+1]) ?>">Berikutnya →</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>
</main></div></div></body></html>
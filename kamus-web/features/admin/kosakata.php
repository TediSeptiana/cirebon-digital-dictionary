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

$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

try {
    // Save edits. The candidate ID is kept stable to preserve references in other tables.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals($csrfToken, $postedToken)) {
            $_SESSION['flash'] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            $id = trim((string)($_POST['id_kandidat'] ?? ''));
            $concept = trim((string)($_POST['konsep_indonesia'] ?? ''));
            $lemma = trim((string)($_POST['lema_cirebon'] ?? ''));
            $meaning = trim((string)($_POST['makna'] ?? ''));

            if ($id === '' || $concept === '' || $lemma === '') {
                $_SESSION['flash'] = 'ID, konsep Indonesia, dan lema Cirebon wajib diisi.';
            } else {
                $update = $pdo->prepare(
                    'UPDATE kosakata
                     SET konsep_indonesia = :konsep,
                         lema_cirebon = :lema,
                         makna = :makna
                     WHERE id_kandidat = :id'
                );
                $update->execute([
                    ':konsep' => $concept,
                    ':lema' => $lemma,
                    ':makna' => $meaning,
                    ':id' => $id
                ]);
                $_SESSION['flash'] = $update->rowCount() > 0
                    ? 'Kosakata berhasil diperbarui.'
                    : 'Tidak ada perubahan pada kosakata.';
            }
        }
        $redirect = 'kosakata.php';
        if ($q !== '') {
            $redirect .= '?q=' . rawurlencode($q);
        }
        header('Location: ' . $redirect);
        exit;
    }

    $where = '';
    $params = [];
    if ($q !== '') {
        $where = 'WHERE (k.id_kandidat ILIKE :q1 OR k.konsep_indonesia ILIKE :q2 OR k.lema_cirebon ILIKE :q3 OR k.makna ILIKE :q4)';
        $like = '%' . $q . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
    }

    $count = $pdo->prepare("SELECT COUNT(*) FROM kosakata k $where");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));

    $stmt = $pdo->prepare("
        SELECT k.id_kandidat, k.konsep_indonesia, k.lema_cirebon, k.makna,
               COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema
        FROM kosakata k
        LEFT JOIN tema t ON t.id_tema = k.id_tema
        $where
        ORDER BY k.id_kandidat
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $words = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    http_response_code(500);
    error_log('Admin kosakata page error: ' . $ex->getMessage());
    exit('Gagal memuat data kosakata. Pastikan tabel kosakata memiliki kolom id_kandidat, konsep_indonesia, lema_cirebon, makna, dan id_tema.');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Kosakata — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb;--cream:#fffaf0}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:1450px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}.toolbar{display:flex;gap:9px;flex-wrap:wrap;padding:15px;background:#fff;border:1px solid var(--line);border-radius:16px;margin-bottom:16px}.toolbar input{flex:1;min-width:200px;border:1px solid #d8e4da;border-radius:11px;padding:11px 13px;font:inherit}.btn{border:0;border-radius:11px;padding:11px 15px;background:var(--green);color:white;font-weight:900;cursor:pointer}.btn.secondary{background:#fff0bf;color:#6f5200}.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden}.panel-head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-head h2{margin:0;font-size:1.1rem}.pill{display:inline-block;padding:5px 9px;border-radius:999px;background:var(--mint);color:var(--green);font-weight:900;font-size:.76rem}.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:1000px}th,td{text-align:left;padding:13px 14px;border-bottom:1px solid #edf1ed;font-size:.87rem;vertical-align:top}th{background:#fbfcfa;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.5px}td strong{display:block}td small{color:var(--muted)}.edit-form{display:grid;grid-template-columns:1fr 1fr;gap:7px;min-width:280px}.edit-form input{width:100%;min-width:0;border:1px solid #d8e4da;border-radius:8px;padding:8px;font:inherit;font-size:.82rem}.edit-form input[name=makna]{grid-column:1/-1}.edit-form button{grid-column:1/-1;justify-self:start}.flash{margin-bottom:15px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}.empty{text-align:center;padding:35px;color:var(--muted)}.pagination{display:flex;justify-content:center;gap:10px;padding:20px}.pagination a{border:1px solid var(--line);border-radius:10px;padding:8px 12px;color:var(--green);font-weight:900}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}}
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
<header class="topbar"><strong>Kelola Kosakata</strong><span class="user">Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span></header>
<main class="content">
<section class="heading"><h1>Kelola kosakata 📖</h1><p>Cari dan perbarui lema, konsep Indonesia, serta makna. ID kosakata dipertahankan agar relasi data tetap aman.</p></section>
<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>
<form class="toolbar" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari ID, lema Cirebon, konsep Indonesia, atau makna"><button class="btn" type="submit">Cari →</button><?php if ($q !== ''): ?><a class="btn secondary" href="kosakata.php">Reset</a><?php endif; ?></form>
<section class="panel">
<div class="panel-head"><h2>Daftar kosakata</h2><span class="pill"><?= number_format($total,0,',','.') ?> data</span></div>
<?php if (!$words): ?><div class="empty">Tidak ada kosakata yang cocok dengan pencarian.</div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Tema</th><th>Konsep Indonesia</th><th>Lema Cirebon</th><th>Makna</th><th>Simpan perubahan</th></tr></thead><tbody>
<?php foreach ($words as $word): ?><tr>
<td><strong><?= e($word['id_kandidat']) ?></strong></td><td><?= e($word['nama_tema']) ?></td>
<td><?= e($word['konsep_indonesia']) ?></td><td><strong><?= e($word['lema_cirebon']) ?></strong></td><td><?= e($word['makna']) ?></td>
<td><form class="edit-form" method="post">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id_kandidat" value="<?= e($word['id_kandidat']) ?>">
<input name="konsep_indonesia" aria-label="Konsep Indonesia" value="<?= e($word['konsep_indonesia']) ?>" required>
<input name="lema_cirebon" aria-label="Lema Cirebon" value="<?= e($word['lema_cirebon']) ?>" required>
<input name="makna" aria-label="Makna" value="<?= e($word['makna']) ?>" placeholder="Makna">
<button class="btn" type="submit">Simpan</button>
</form></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($totalPages > 1): ?><nav class="pagination"><?php if ($page > 1): ?><a href="?<?= http_build_query(['q'=>$q,'page'=>$page-1]) ?>">← Sebelumnya</a><?php endif; ?><span>Halaman <?= $page ?> / <?= $totalPages ?></span><?php if ($page < $totalPages): ?><a href="?<?= http_build_query(['q'=>$q,'page'=>$page+1]) ?>">Berikutnya →</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
</section>
</main></div></div></body></html>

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

// ==========================================
// FITUR EKSPOR CSV
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    // Helper: netralkan formula saat CSV dibuka di spreadsheet.
    // Excel/LibreOffice menganggap sel berawalan = + - @ sebagai formula
    // dan bisa mengeksekusinya. Apostrof membuat sel diperlakukan sebagai teks.
    $safeCsvCell = static function ($value): string {
        $value = (string)$value;
        if (preg_match('/^[\t\r\n ]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }
        return $value;
    };

    try {
        $stmt = $pdo->query("
            SELECT k.id_kandidat, t.nama_tema, k.konsep_indonesia, k.lema_cirebon,
                   k.makna, k.headword_asal, k.relation, k.catatan,
                   k.qc_score, k.qc_status_detail
            FROM kosakata k
            LEFT JOIN tema t ON t.id_tema = k.id_tema
            ORDER BY k.id_kandidat ASC
        ");
        $exportData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="kamus_cirebon_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        // Tambahkan BOM agar karakter teks terbaca rapi di Excel
        fputs($output, "\xEF\xBB\xBF");

        // Tulis Header
        fputcsv($output, ['id_kandidat', 'tema', 'konsep_indonesia', 'lema_cirebon', 'makna', 'headword_asal', 'relation', 'catatan', 'qc_score', 'qc_status_detail']);

        // Tulis Data
        foreach ($exportData as $row) {
            fputcsv($output, [
                $safeCsvCell($row['id_kandidat'] ?? ''),
                $safeCsvCell($row['nama_tema'] ?? ''),
                $safeCsvCell($row['konsep_indonesia'] ?? ''),
                $safeCsvCell($row['lema_cirebon'] ?? ''),
                $safeCsvCell($row['makna'] ?? ''),
                $safeCsvCell($row['headword_asal'] ?? ''),
                $safeCsvCell($row['relation'] ?? ''),
                $safeCsvCell($row['catatan'] ?? ''),
                is_numeric($row['qc_score']) ? $row['qc_score'] : $safeCsvCell($row['qc_score'] ?? ''),
                $safeCsvCell($row['qc_status_detail'] ?? ''),
            ]);
        }
        fclose($output);
        exit;
    } catch (Throwable $e) {
        error_log('CSV export error: ' . $e->getMessage());
        http_response_code(500);
        exit('Gagal mengekspor data. Silakan coba lagi atau hubungi administrator.');
    }
}

try {
    // Ambil daftar tema untuk dropdown di form Tambah
    $themes = $pdo->query("SELECT id_tema, nama_tema FROM tema ORDER BY nama_tema")->fetchAll(PDO::FETCH_ASSOC);

    // Proses POST (Create, Update, Delete)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        $action = (string)($_POST['action'] ?? 'update'); // default ke update untuk backward compatibility

        if (!hash_equals($csrfToken, $postedToken)) {
            $_SESSION['flash'] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            $id = trim((string)($_POST['id_kandidat'] ?? ''));

            if ($action === 'create') {
                $temaId = (int)($_POST['id_tema'] ?? 0);
                $concept = trim((string)($_POST['konsep_indonesia'] ?? ''));
                $lemma = trim((string)($_POST['lema_cirebon'] ?? ''));
                $meaning = trim((string)($_POST['makna'] ?? ''));

                if ($id === '' || $temaId <= 0 || $concept === '' || $lemma === '') {
                    $_SESSION['flash'] = 'ID, Tema, Konsep Indonesia, dan Lema Cirebon wajib diisi.';
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO kosakata (id_kandidat, id_tema, konsep_indonesia, lema_cirebon, makna) 
                         VALUES (:id, :tema, :konsep, :lema, :makna)'
                    );
                    try {
                        $insert->execute([
                            ':id' => $id, ':tema' => $temaId, 
                            ':konsep' => $concept, ':lema' => $lemma, ':makna' => $meaning
                        ]);
                        $_SESSION['flash'] = 'Kosakata baru berhasil ditambahkan.';
                    } catch (PDOException $e) {
                        // Tangkap error jika ID sudah ada (Unique Violation)
                        if ($e->getCode() === '23505') {
                            $_SESSION['flash'] = 'Gagal: ID Kandidat "' . $id . '" sudah digunakan.';
                        } else {
                            throw $e;
                        }
                    }
                }
            } 
            elseif ($action === 'delete') {
                if ($id !== '') {
                    // Hapus data anak terlebih dahulu (karena tidak ada ON DELETE CASCADE di DB)
                    $pdo->prepare("DELETE FROM contoh WHERE id_kandidat = :id")->execute([':id' => $id]);
                    $pdo->prepare("DELETE FROM validasi WHERE id_kandidat = :id")->execute([':id' => $id]);
                    
                    // Hapus data utama
                    $del = $pdo->prepare("DELETE FROM kosakata WHERE id_kandidat = :id");
                    $del->execute([':id' => $id]);
                    $_SESSION['flash'] = 'Kosakata beserta data terkait berhasil dihapus.';
                }
            } 
            elseif ($action === 'update') {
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
                        ':konsep' => $concept, ':lema' => $lemma, ':makna' => $meaning, ':id' => $id
                    ]);
                    $_SESSION['flash'] = $update->rowCount() > 0
                        ? 'Kosakata berhasil diperbarui.'
                        : 'Tidak ada perubahan pada kosakata.';
                }
            }
        }
        
        $redirect = 'kosakata.php';
        if ($q !== '') {
            $redirect .= '?q=' . rawurlencode($q);
        }
        header('Location: ' . $redirect);
        exit;
    }

    // Proses GET (Read/Pagination)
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
    exit('Gagal memuat data kosakata. Pastikan struktur tabel sesuai.');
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
.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.user{color:var(--muted);font-size:.88rem}.content{max-width:1450px;margin:auto;padding:28px}.heading{padding:23px 25px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p{margin:0;color:#5e7368}.toolbar{display:flex;gap:9px;flex-wrap:wrap;padding:15px;background:#fff;border:1px solid var(--line);border-radius:16px;margin-bottom:16px}.toolbar input{flex:1;min-width:200px;border:1px solid #d8e4da;border-radius:11px;padding:11px 13px;font:inherit}.btn{border:0;border-radius:11px;padding:11px 15px;background:var(--green);color:white;font-weight:900;cursor:pointer;transition:opacity .2s}.btn:hover{opacity:0.9}.btn.secondary{background:#fff0bf;color:#6f5200}.btn-danger{background:#e74c3c !important;color:white;}
.panel{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden}.panel-head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-head h2{margin:0;font-size:1.1rem}.pill{display:inline-block;padding:5px 9px;border-radius:999px;background:var(--mint);color:var(--green);font-weight:900;font-size:.76rem}.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:1000px}th,td{text-align:left;padding:13px 14px;border-bottom:1px solid #edf1ed;font-size:.87rem;vertical-align:top}th{background:#fbfcfa;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.5px}td strong{display:block}td small{color:var(--muted)}.edit-form{display:grid;grid-template-columns:1fr 1fr;gap:7px;min-width:280px}.edit-form input{width:100%;min-width:0;border:1px solid #d8e4da;border-radius:8px;padding:8px;font:inherit;font-size:.82rem}.edit-form input[name=makna]{grid-column:1/-1}.edit-form .action-btns{grid-column:1/-1;display:flex;gap:8px;}.flash{margin-bottom:15px;padding:12px 15px;border-radius:12px;background:var(--mint);color:var(--green);font-weight:800}.empty{text-align:center;padding:35px;color:var(--muted)}.pagination{display:flex;justify-content:center;gap:10px;padding:20px}.pagination a{border:1px solid var(--line);border-radius:10px;padding:8px 12px;color:var(--green);font-weight:900}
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
<header class="topbar">
  <strong>Kelola Kosakata</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span class="user">Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span>
  </div>
</header>
<main class="content">
<section class="heading"><h1>Kelola kosakata 📖</h1><p>Tambah, edit, atau hapus data kamus secara langsung.</p></section>

<?php if ($flash !== ''): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>

<!-- FORM TAMBAH KOSAKATA -->
<section class="panel" style="margin-bottom: 20px;">
  <div class="panel-head"><h2>➕ Tambah Kosakata Baru</h2></div>
  <div style="padding: 20px;">
    <form method="post" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items: end;">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="create">
      
      <div>
        <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">ID Kandidat</label>
        <input type="text" name="id_kandidat" required placeholder="Contoh: K001" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
      </div>
      <div>
        <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Tema</label>
        <select name="id_tema" required style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
          <option value="">-- Pilih Tema --</option>
          <?php foreach ($themes as $t): ?>
            <option value="<?= e((string)$t['id_tema']) ?>"><?= e($t['nama_tema']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Konsep Indonesia</label>
        <input type="text" name="konsep_indonesia" required placeholder="Contoh: Makan" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
      </div>
      <div>
        <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Lema Cirebon</label>
        <input type="text" name="lema_cirebon" required placeholder="Contoh: Mangan" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
      </div>
      <div>
        <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Makna (Opsional)</label>
        <input type="text" name="makna" placeholder="Contoh: Menyuap makanan" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
      </div>
      <div>
        <button class="btn" type="submit" style="width:100%;">Tambah Data</button>
      </div>
    </form>
  </div>
</section>

<form class="toolbar" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari ID, lema, konsep, atau makna...">
  <button class="btn" type="submit">Cari →</button>
  <?php if ($q !== ''): ?><a class="btn secondary" href="kosakata.php">Reset</a><?php endif; ?>
  
  <!-- TOMBOL EKSPOR BARU -->
  <a href="kosakata.php?action=export" class="btn" style="background:#6a83c9; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">⬇️ Ekspor CSV</a>
</form>

<section class="panel">
<div class="panel-head"><h2>Daftar kosakata</h2><span class="pill"><?= number_format($total,0,',','.') ?> data</span></div>
<?php if (!$words): ?><div class="empty">Tidak ada kosakata yang cocok dengan pencarian.</div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Tema</th><th>Konsep Indonesia</th><th>Lema Cirebon</th><th>Makna</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($words as $word): ?><tr>
<td><strong><?= e($word['id_kandidat']) ?></strong></td><td><?= e($word['nama_tema']) ?></td>
<td><?= e($word['konsep_indonesia']) ?></td><td><strong><?= e($word['lema_cirebon']) ?></strong></td><td><?= e($word['makna']) ?></td>
<td>
  <form class="edit-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="id_kandidat" value="<?= e($word['id_kandidat']) ?>">
    
    <input name="konsep_indonesia" aria-label="Konsep Indonesia" value="<?= e($word['konsep_indonesia']) ?>" required>
    <input name="lema_cirebon" aria-label="Lema Cirebon" value="<?= e($word['lema_cirebon']) ?>" required>
    <input name="makna" aria-label="Makna" value="<?= e($word['makna']) ?>" placeholder="Makna">
    
    <div class="action-btns" style="flex-wrap: wrap;">
      <button class="btn" type="submit" name="action" value="update">Simpan</button>
      <button class="btn btn-danger" type="submit" name="action" value="delete" onclick="return confirm('Yakin ingin menghapus kosakata ini? Data contoh dan validasi terkait juga akan terhapus.');">Hapus</button>
      <a href="contoh.php?id=<?= urlencode($word['id_kandidat']) ?>" class="btn" style="background:#6a83c9; text-decoration:none; text-align:center; padding:11px 15px;">💬 Contoh</a>
    </div>
  </form>
</td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($totalPages > 1): ?><nav class="pagination"><?php if ($page > 1): ?><a href="?<?= http_build_query(['q'=>$q,'page'=>$page-1]) ?>">← Sebelumnya</a><?php endif; ?><span>Halaman <?= $page ?> / <?= $totalPages ?></span><?php if ($page < $totalPages): ?><a href="?<?= http_build_query(['q'=>$q,'page'=>$page+1]) ?>">Berikutnya →</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
</section>
</main></div></div></body></html>
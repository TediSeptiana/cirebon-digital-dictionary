<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../../config/database.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = (string)$_SESSION['csrf_token'];
$message = '';
$error = false;

// Ambil struktur tabel staging
try {
    $colsStmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'staging_csv' ORDER BY ordinal_position");
    $stagingColumns = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $ex) { $stagingColumns = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'upload');
    
    // ==========================================
    // PROSES 0: BERSIHKAN STAGING
    // ==========================================
    if ($action === 'clear') {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
            $message = 'Sesi tidak valid.'; $error = true;
        } else {
            try {
                $pdo->exec("TRUNCATE TABLE staging_csv");
                $message = 'Data di staging berhasil dibersihkan.';
            } catch (Throwable $ex) {
                error_log('Clear staging error: ' . $ex->getMessage());
                $message = 'Gagal membersihkan staging. Silakan coba lagi atau hubungi administrator.'; $error = true;
            }
        }
    }
    // ==========================================
    // PROSES 1: UPLOAD CSV KE STAGING
    // ==========================================
    elseif ($action === 'upload') {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
            $message = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.'; $error = true;
        } elseif (!$stagingColumns) {
            $message = 'Tabel staging_csv tidak ditemukan pada schema database aktif.'; $error = true;
        } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Pilih file CSV yang valid.'; $error = true;
        } elseif ((int)$_FILES['csv_file']['size'] > 10 * 1024 * 1024) {
            $message = 'Ukuran file maksimal 10 MB.'; $error = true;
        } elseif (strtolower(pathinfo((string)$_FILES['csv_file']['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $message = 'File harus berekstensi .csv.'; $error = true;
        } else {
            $fh = fopen($_FILES['csv_file']['tmp_name'], 'rb');
            $headers = $fh ? fgetcsv($fh, 0, ',') : false;
            if (!$fh || !$headers || count($headers) < 2) {
                $message = 'Header CSV tidak terbaca. Pastikan file memakai delimiter koma dan memiliki header.'; $error = true;
                if ($fh) fclose($fh);
            } else {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
                $headers = array_map(function($v) { return trim((string)$v, " \t\n\r\0\x0B\""); }, $headers);
                $columns = array_values(array_intersect($headers, $stagingColumns));
                if (!in_array('id_kandidat', $columns, true)) {
                    $message = 'Kolom id_kandidat tidak ditemukan di CSV atau staging_csv.'; $error = true; fclose($fh);
                } else {
                    $missing = array_values(array_diff($headers, $stagingColumns));
                    $inserted = 0; $skipped = 0;
                    try {
                        $quoted = array_map(function($c) { return '"' . str_replace('"', '""', $c) . '"'; }, $columns);
                        $ph = [];
                        foreach ($columns as $i => $c) $ph[] = ':v' . $i;
                        $stmt = $pdo->prepare('INSERT INTO staging_csv (' . implode(',', $quoted) . ') VALUES (' . implode(',', $ph) . ')');
                        $pdo->beginTransaction();
                        while (($row = fgetcsv($fh, 0, ',')) !== false) {
                            if (count($row) === 1 && trim((string)$row[0]) === '') continue;
                            if (count($row) !== count($headers)) { $skipped++; continue; }
                            $values = [];
                            foreach ($columns as $i => $col) {
                                $index = array_search($col, $headers, true);
                                $val = ($index === false) ? null : $row[$index];
                                $values[':v' . $i] = ($val === '') ? null : $val;
                            }
                            try { $stmt->execute($values); $inserted++; }
                            catch (PDOException $rowEx) {
                                if ($rowEx->getCode() === '23505') $skipped++;
                                else throw $rowEx;
                            }
                        }
                        $pdo->commit();
                        $message = 'Upload berhasil: ' . $inserted . ' baris masuk ke staging_csv.';
                        if ($skipped) $message .= ' ' . $skipped . ' baris dilewati.';
                        if ($missing) $message .= ' Kolom diabaikan: ' . implode(', ', $missing) . '.';
                    } catch (Throwable $ex) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        error_log('CSV import error: ' . $ex->getMessage());
                        $message = 'Upload gagal diproses. Periksa format CSV dan coba lagi atau hubungi administrator.'; $error = true;
                    }
                    fclose($fh);
                }
            }
        }
    }
    
    // ==========================================
    // PROSES 2: PROMOSI STAGING KE TABEL UTAMA
    // ==========================================
    elseif ($action === 'promote') {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
            $message = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.'; $error = true;
        } else {
            try {
                $stagingRows = $pdo->query("SELECT * FROM staging_csv")->fetchAll(PDO::FETCH_ASSOC);
                if (count($stagingRows) === 0) {
                    throw new Exception("Tabel staging_csv kosong. Tidak ada data untuk diproses.");
                }

                $pdo->beginTransaction();

                $insertTema = $pdo->prepare("INSERT INTO tema (nama_tema) VALUES (:tema) ON CONFLICT (nama_tema) DO NOTHING");
                $getTema = $pdo->prepare("SELECT id_tema FROM tema WHERE nama_tema = :tema");
                
                $insertKosakata = $pdo->prepare("
                    INSERT INTO kosakata (id_kandidat, id_tema, konsep_indonesia, lema_cirebon, makna, headword_asal, relation, catatan, qc_score, qc_status_detail)
                    VALUES (:id, :id_tema, :konsep, :lema, :makna, :headword, :relation, :catatan, :qc_score, :qc_detail)
                    ON CONFLICT (id_kandidat) DO UPDATE SET
                        id_tema = EXCLUDED.id_tema, konsep_indonesia = EXCLUDED.konsep_indonesia,
                        lema_cirebon = EXCLUDED.lema_cirebon, makna = EXCLUDED.makna,
                        headword_asal = EXCLUDED.headword_asal, relation = EXCLUDED.relation,
                        catatan = EXCLUDED.catatan, qc_score = EXCLUDED.qc_score,
                        qc_status_detail = EXCLUDED.qc_status_detail
                ");
                
                $insertContoh = $pdo->prepare("
                    INSERT INTO contoh (id_kandidat, contoh_cirebon, terjemahan_contoh, status_contoh)
                    SELECT :id, :contoh, :terjemahan, :status WHERE NOT EXISTS (SELECT 1 FROM contoh WHERE id_kandidat = :id2)
                ");
                
                $insertValidasi = $pdo->prepare("
                    INSERT INTO validasi (id_kandidat, status_seleksi, status_validasi_bahasa)
                    SELECT :id, :seleksi, :validasi WHERE NOT EXISTS (SELECT 1 FROM validasi WHERE id_kandidat = :id2)
                ");

                $processed = 0;
                foreach ($stagingRows as $row) {
                    $id = trim((string)($row['id_kandidat'] ?? ''));
                    if ($id === '') continue;

                    // CEK PANJANG ID (Maksimal 20 karakter sesuai database)
                    if (mb_strlen($id) > 20) {
                        throw new Exception("Gagal: ID Kandidat '{$id}' terlalu panjang. Maksimal 20 karakter.");
                    }

                    $temaName = trim((string)($row['tema'] ?? ''));
                    $id_tema = null;
                    if ($temaName !== '') {
                        $insertTema->execute([':tema' => $temaName]);
                        $getTema->execute([':tema' => $temaName]);
                        $id_tema = $getTema->fetchColumn() ?: null;
                    }

                    $insertKosakata->execute([
                        ':id' => $id, ':id_tema' => $id_tema,
                        ':konsep' => trim((string)($row['konsep_indonesia'] ?? '')),
                        ':lema' => trim((string)($row['lema_cirebon'] ?? '')),
                        ':makna' => trim((string)($row['makna_dari_csv'] ?? '')),
                        ':headword' => trim((string)($row['headword_asal'] ?? '')),
                        ':relation' => trim((string)($row['relation'] ?? '')),
                        ':catatan' => trim((string)($row['catatan'] ?? '')),
                        ':qc_score' => !empty($row['qc_score']) ? $row['qc_score'] : null,
                        ':qc_detail' => trim((string)($row['qc_status_detail'] ?? ''))
                    ]);

                    $insertContoh->execute([
                        ':id' => $id, ':contoh' => trim((string)($row['contoh_cirebon'] ?? '')),
                        ':terjemahan' => trim((string)($row['terjemahan_contoh'] ?? '')),
                        ':status' => trim((string)($row['status_contoh'] ?? '')), ':id2' => $id
                    ]);

                    $insertValidasi->execute([
                        ':id' => $id, ':seleksi' => trim((string)($row['status_seleksi'] ?? '')),
                        ':validasi' => trim((string)($row['status_validasi_bahasa'] ?? 'belum_divalidasi')), ':id2' => $id
                    ]);

                    $processed++;
                }
                
                // Kosongkan staging setelah sukses
                $pdo->exec("TRUNCATE TABLE staging_csv");
                
                $pdo->commit();
                $message = 'Berhasil memproses ' . $processed . ' baris ke tabel utama. Staging kini kosong.';
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Promote error: ' . $ex->getMessage());
                $message = 'Gagal memproses data ke tabel utama. Silakan coba lagi atau hubungi administrator.'; $error = true;
            }
        }
    }
}

$count = 0;
$countError = false;
if ($stagingColumns) {
    try {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM staging_csv')->fetchColumn();
    } catch (Throwable $ex) {
        error_log('Staging count error: ' . $ex->getMessage());
        $countError = true;
    }
}
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Import CSV — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.content{max-width:1100px;margin:auto;padding:28px}.heading{padding:24px 26px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p,.muted{margin:0;color:var(--muted);font-size:.9rem}.panel{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;margin-bottom:18px}.panel h2{margin:0 0 8px;font-size:1.15rem}.drop{margin-top:18px;padding:25px;border:2px dashed #bdd9c4;background:#f8fff9;border-radius:16px}.drop label{display:block;font-weight:900;margin-bottom:10px}.drop input{width:100%;padding:12px;border:1px solid #d8e4da;background:#fff;border-radius:11px;font:inherit}.btn{display:inline-block;border:0;border-radius:12px;padding:12px 17px;background:var(--green);color:#fff;font:inherit;font-weight:900;cursor:pointer;margin-top:16px;transition:opacity .2s}.btn:hover{opacity:0.9}.btn.secondary{background:var(--yellow);color:var(--dark);}.btn-danger{background:#e74c3c;color:#fff;margin-top:0;padding:9px 15px;font-size:.88rem;}.btn-danger:hover{background:#c0392b;}.flash{padding:14px 16px;border-radius:13px;margin-bottom:18px;font-weight:800}.success{background:var(--mint);color:var(--green)}.error{background:var(--pink);color:#9b3348}.stat-wrap{display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid var(--line);border-radius:15px;padding:15px 20px;margin-bottom:18px}.stat-wrap small{display:block;color:var(--muted);font-weight:800;margin-bottom:4px;}.stat-wrap strong{display:block;font-size:1.6rem}.warning{background:#fff7dd;border-radius:12px;padding:13px 15px;color:#745600;font-size:.9rem;margin-top:18px}code{background:#f1f4ef;padding:2px 5px;border-radius:5px}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}.panel{padding:18px}}
</style></head><body>
<div class="layout"><aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a><a href="kosakata.php"><span>📖</span>Kelola Kosakata</a><a href="validasi.php"><span>✓</span>Validasi Bahasa</a><a class="active" href="import.php"><span>⇧</span>Import CSV</a>
</nav><div class="navlabel">Akun</div><nav class="nav"><a href="logout.php?token=<?= e($_SESSION['csrf_token'] ?? '') ?>"><span>↪</span>Keluar</a></nav>
</aside><div class="main">
    <header class="topbar">
  <strong>Import CSV</strong>
  <div style="display:flex; align-items:center; gap:15px;">
    <a href="../../index.php" target="_blank" style="background:var(--mint); color:var(--green); padding:7px 12px; border-radius:8px; font-weight:800; font-size:.85rem; border:1px solid #bce1cb;">🌐 Lihat Website</a>
    <span>Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span>
  </div>
</header>
<main class="content">
<section class="heading"><h1>Masukkan data kamus 📥</h1><p>Unggah CSV untuk memasukkan banyak baris sekaligus.</p></section>

<?php if ($message !== ''): ?><div class="flash <?= $error ? 'error' : 'success' ?>"><?= e($message) ?></div><?php endif; ?>
<?php if ($countError): ?><div class="flash error">Jumlah baris staging tidak dapat dimuat karena masalah pada server. Coba muat ulang halaman atau hubungi administrator.</div><?php endif; ?>

<div class="stat-wrap">
  <div>
    <small>Jumlah baris di staging_csv</small>
    <strong><?= number_format($count,0,',','.') ?> baris</strong>
  </div>
  <?php if ($count > 0 && !$countError): ?>
  <form method="post" onsubmit="return confirm('Yakin ingin menghapus semua data di staging? Data yang sudah di staging tidak akan bisa dikembalikan.');">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="clear">
    <button class="btn btn-danger" type="submit">🗑️ Bersihkan Staging</button>
  </form>
  <?php endif; ?>
</div>

<!-- PANEL 1: UPLOAD CSV -->
<section class="panel">
  <h2>1. Unggah file CSV ke Staging</h2>
  <p class="muted">Maksimal 10 MB. CSV harus memiliki header dengan delimiter koma.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="upload">
    <div class="drop">
      <label for="csv_file">Pilih file CSV</label>
      <input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required>
      <p class="muted" style="margin-top:9px">Contoh nama file: kamus_publish_final.csv</p>
    </div>
    <button class="btn" type="submit">Mulai Upload →</button>
  </form>
</section>

<!-- PANEL 2: PROMOSI KE TABEL UTAMA -->
<section class="panel" style="border-color: <?= $count > 0 ? '#9ccab0' : 'var(--line)' ?>; <?= $count > 0 ? 'background:#f7fff8;' : '' ?>">
  <h2>2. Proses ke Tabel Utama</h2>
  <p class="muted">Pindahkan data dari <code>staging_csv</code> ke tabel <code>kosakata</code>, <code>tema</code>, <code>contoh</code>, dan <code>validasi</code>. Tabel staging akan dikosongkan setelah berhasil.</p>
  
  <form method="post" onsubmit="return confirm('Yakin ingin memproses data ini ke tabel utama? Pastikan CSV sudah benar.');">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="promote">
    <button class="btn" type="submit" <?= $count === 0 ? 'disabled' : '' ?> style="<?= $count === 0 ? 'opacity:0.5;cursor:not-allowed;background:#a0a0a0;' : '' ?>">🚀 Proses ke Tabel Utama →</button>
  </form>
</section>

</main></div></div></body></html>
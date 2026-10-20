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

try {
    $colsStmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'staging_csv' ORDER BY ordinal_position");
    $stagingColumns = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $ex) { $stagingColumns = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                    $message = 'Impor selesai: ' . $inserted . ' baris ditambahkan ke staging_csv.';
                    if ($skipped) $message .= ' ' . $skipped . ' baris dilewati karena ID duplikat atau jumlah kolom tidak sesuai.';
                    if ($missing) $message .= ' Kolom yang tidak ada di tabel staging dan diabaikan: ' . implode(', ', $missing) . '.';
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('CSV import error: ' . $ex->getMessage());
                    $message = 'Impor gagal. Periksa struktur staging_csv dan log PHP. Detail: ' . $ex->getMessage(); $error = true;
                }
                fclose($fh);
            }
        }
    }
}
$count = 0;
if ($stagingColumns) { try { $count = (int)$pdo->query('SELECT COUNT(*) FROM staging_csv')->fetchColumn(); } catch (Throwable $ex) {} }
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Import CSV — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--ink:#203a32;--muted:#68786f;--line:#e3ebe4;--mint:#e3f6e9;--pink:#ffe5eb}
*{box-sizing:border-box}body{margin:0;background:#f6f8f3;color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.5}a{text-decoration:none;color:inherit}.layout{min-height:100vh;display:grid;grid-template-columns:235px 1fr}.sidebar{background:var(--dark);color:#fff;padding:23px 16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;margin:0 7px 30px}.mark{width:42px;height:42px;border-radius:14px;background:var(--yellow);display:grid;place-items:center;font-size:1.4rem}.brand small{display:block;color:#cce2d7;font-size:.7rem;font-weight:500}.navlabel{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:#b6d3c6;margin:20px 10px 8px}.nav a{display:block;padding:11px 12px;border-radius:12px;color:#e8f5ee;font-weight:800;margin:4px 0}.nav a.active,.nav a:hover{background:#ffffff1c}.nav a span{display:inline-block;width:26px}.main{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;gap:12px}.content{max-width:1100px;margin:auto;padding:28px}.heading{padding:24px 26px;border-radius:22px;background:linear-gradient(120deg,#dff7ff,#f1ffed 60%,#fff0c9);margin-bottom:20px}.heading h1{margin:0 0 5px;font-size:clamp(1.6rem,3vw,2.3rem)}.heading p,.muted{margin:0;color:var(--muted);font-size:.9rem}.panel{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;margin-bottom:18px}.panel h2{margin:0 0 8px;font-size:1.15rem}.drop{margin-top:18px;padding:25px;border:2px dashed #bdd9c4;background:#f8fff9;border-radius:16px}.drop label{display:block;font-weight:900;margin-bottom:10px}.drop input{width:100%;padding:12px;border:1px solid #d8e4da;background:#fff;border-radius:11px;font:inherit}.btn{display:inline-block;border:0;border-radius:12px;padding:12px 17px;background:var(--green);color:#fff;font:inherit;font-weight:900;cursor:pointer;margin-top:16px}.flash{padding:14px 16px;border-radius:13px;margin-bottom:18px;font-weight:800}.success{background:var(--mint);color:var(--green)}.error{background:var(--pink);color:#9b3348}.stat{display:inline-block;background:#fff;border:1px solid var(--line);border-radius:15px;padding:15px 18px;margin-bottom:18px}.stat small{display:block;color:var(--muted);font-weight:800}.stat strong{display:block;font-size:1.6rem}.warning{background:#fff7dd;border-radius:12px;padding:13px 15px;color:#745600;font-size:.9rem;margin-top:18px}code{background:#f1f4ef;padding:2px 5px;border-radius:5px}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:12px}.brand{margin:0 6px 10px}.navlabel{display:none}.nav{display:flex;overflow-x:auto;gap:4px}.nav a{white-space:nowrap}.topbar{height:auto;padding:14px 16px}.content{padding:17px 12px}.panel{padding:18px}}
</style></head><body>
<div class="layout"><aside class="sidebar">
<a class="brand" href="dashboard.php"><span class="mark">📚</span><span>Kamus Cirebon<small>Admin Panel</small></span></a>
<div class="navlabel">Menu utama</div><nav class="nav">
<a href="dashboard.php"><span>▦</span>Dashboard</a><a href="kosakata.php"><span>📖</span>Kelola Kosakata</a><a href="validasi.php"><span>✓</span>Validasi Bahasa</a><a class="active" href="import.php"><span>⇧</span>Import CSV</a>
</nav><div class="navlabel">Akun</div><nav class="nav"><a href="logout.php"><span>↪</span>Keluar</a></nav>
</aside><div class="main">
<header class="topbar"><strong>Import CSV</strong><span>Admin: <b><?= e($_SESSION['admin_username'] ?? 'Admin') ?></b></span></header>
<main class="content">
<section class="heading"><h1>Masukkan data kamus 📥</h1><p>Unggah CSV untuk memasukkan banyak baris sekaligus ke tabel staging.</p></section>
<?php if ($message !== ''): ?><div class="flash <?= $error ? 'error' : 'success' ?>"><?= e($message) ?></div><?php endif; ?>
<div class="stat"><small>Jumlah baris di staging_csv</small><strong><?= number_format($count,0,',','.') ?></strong></div>
<section class="panel"><h2>Unggah file CSV</h2><p class="muted">Maksimal 10 MB. CSV harus memiliki header dengan delimiter koma. Kolom yang namanya cocok dengan tabel staging_csv akan diimpor.</p>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<div class="drop"><label for="csv_file">Pilih file CSV</label><input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required><p class="muted" style="margin-top:9px">Contoh: kamus_publish_final.csv</p></div>
<button class="btn" type="submit">Mulai import →</button></form>
<div class="warning"><strong>Perhatian:</strong> file ini memasukkan data ke <code>staging_csv</code> saja. Data belum otomatis dipindahkan ke tabel utama <code>kosakata</code>, <code>tema</code>, <code>contoh</code>, atau <code>validasi</code>.</div>
</section></main></div></div></body></html>

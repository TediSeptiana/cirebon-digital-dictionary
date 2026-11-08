<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Koneksi database belum tersedia. Periksa config/database.php.');
}

$q = trim((string)($_GET['q'] ?? ''));
$arah = (string)($_GET['arah'] ?? 'id-to-crb');
if (!in_array($arah, ['id-to-crb', 'crb-to-id'], true)) {
    $arah = 'id-to-crb';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 18;
$offset = ($page - 1) * $perPage;

// Batasi panjang query untuk mencegah abuse.
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/**
 * Highlight substring di dalam teks yang SUDAH di-escape.
 * Selamat terhadap regex special char & HTML entity karena
 * query juga di-escape dulu sebelum di-quote.
 */
// YANG BENAR
function highlight(string $text, string $query): string {
    $safeText = e($text);
    if ($query === '' || $safeText === '') {
        return $safeText;
    }
    
    $safeQuery = e($query);
    // preg_quote mengamankan karakter khusus regex
    $pattern = '/' . preg_quote($safeQuery, '/') . '/iu';
    
    // Gunakan $0 untuk menggantikan teks yang cocok
    $result = preg_replace($pattern, '<mark>$0</mark>', $safeText);
    
    return $result ?? $safeText;
}

$total = 0;
$totalPages = 1;
$words = [];
$error = '';

if ($q !== '') {
    try {
        // Escape wildcard % dan _ agar input user tidak diperlakukan sebagai wildcard.
        $escapedQ = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $q
        );
        $like = '%' . $escapedQ . '%';

        if ($arah === 'id-to-crb') {
            $whereSql = "(k.konsep_indonesia ILIKE :q OR k.makna ILIKE :q)";
        } else {
            $whereSql = "(k.lema_cirebon ILIKE :q OR k.headword_asal ILIKE :q)";
        }

        $count = $pdo->prepare("SELECT COUNT(*) FROM kosakata k WHERE $whereSql");
        $count->execute([':q' => $like]);
        $total = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));

        if ($total > 0) {
            $stmt = $pdo->prepare("
                SELECT k.id_kandidat, k.lema_cirebon, k.konsep_indonesia, k.makna,
                       COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema
                FROM kosakata k
                LEFT JOIN tema t ON t.id_tema = k.id_tema
                WHERE $whereSql
                ORDER BY k.lema_cirebon
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':q', $like, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $words = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $ex) {
        http_response_code(500);
        error_log('Search page error: ' . $ex->getMessage());
        $error = 'Terjadi masalah saat mengambil hasil pencarian.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Cari kosakata Bahasa Cirebon di kamus digital.">
<title><?= $q !== '' ? e($q) . ' — ' : '' ?>Pencarian — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#697970;--mint:#e3f6e9;--pink:#ffe5eb;--blue:#dff3ff;--line:#e5ece5;--shadow:0 10px 26px rgba(36,72,55,.08)}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.55}a{color:inherit;text-decoration:none}input,button,select{font:inherit}.wrap{width:min(1120px,calc(100% - 36px));margin:auto}
.topbar{background:#fff;border-bottom:1px solid var(--line)}.nav{min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:1.15rem;line-height:1.1}.mark{width:44px;height:44px;border-radius:15px;background:var(--yellow);display:grid;place-items:center;font-size:1.5rem}.brand em{color:#e99b00;font-style:normal}.brand small{display:block;font-size:.68rem;color:var(--muted);margin-top:4px}.navlinks{display:flex;gap:8px}.navlinks a{padding:10px 14px;border-radius:999px;font-size:.9rem;font-weight:800}.navlinks a:hover,.navlinks .active{background:var(--mint);color:var(--green)}
.hero{padding:38px 0 34px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);position:relative;overflow:hidden}.hero:after{content:"🔎";position:absolute;right:8%;top:20px;font-size:4.5rem;opacity:.4}.eyebrow{display:inline-block;background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 12px;color:var(--green);font-size:.82rem;font-weight:900}.crumb{margin-bottom:15px;color:var(--muted);font-size:.88rem;font-weight:700}.crumb a{color:var(--green)}h1{font-size:clamp(1.9rem,3.6vw,3rem);line-height:1.1;letter-spacing:-1px;margin:14px 0 12px}h1 span{color:#e99b00}
.search-form{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;padding:8px;background:#fff;border:2px solid #e9f0e9;border-radius:18px;box-shadow:var(--shadow);max-width:720px}.search-form input[type=search]{flex:1;min-width:0;padding:12px 12px;border:0;outline:0;background:transparent;font-size:1rem}.search-form button{border:0;border-radius:12px;background:var(--green);color:white;font-weight:900;padding:12px 20px;cursor:pointer}.search-form button:hover{background:var(--dark)}
.direction{display:flex;flex-wrap:wrap;gap:8px;margin-top:11px}.direction label{cursor:pointer;border:1px solid #d4dfd6;background:rgba(255,255,255,.8);padding:7px 12px;border-radius:999px;font-size:.84rem;font-weight:700;display:inline-flex;align-items:center;gap:6px}.direction label.is-active{background:var(--mint);border-color:var(--green);color:var(--green)}.direction input{accent-color:var(--green);margin:0}
main{padding:32px 0 64px}.section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:20px}.kicker{color:var(--green);font-weight:900;font-size:.87rem}h2{margin:4px 0 0;font-size:clamp(1.4rem,2.6vw,1.9rem);line-height:1.2}.count-pill{background:#fff0bf;padding:7px 13px;border-radius:999px;font-size:.83rem;font-weight:900;white-space:nowrap}
.word-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.word-card{display:block;background:#fff;border:1px solid var(--line);border-radius:19px;padding:18px;box-shadow:0 5px 14px #234b3507;transition:transform .18s,box-shadow .18s}.word-card:hover{transform:translateY(-3px);box-shadow:var(--shadow)}.word-card .tag{display:inline-block;border-radius:999px;padding:4px 9px;font-size:.72rem;font-weight:900;background:var(--mint);color:var(--green);margin-bottom:8px}.word-card strong{display:block;font-size:1.28rem;color:var(--green);overflow-wrap:anywhere}.word-card .meaning{display:block;margin-top:4px;color:var(--muted);overflow-wrap:anywhere}.word-card .more{display:block;margin-top:12px;color:var(--green);font-weight:900;font-size:.85rem}.word-card mark{background:#ffdf6b;color:inherit;padding:0 2px;border-radius:3px}
.empty{background:#fff;border:2px dashed #d7e5d9;border-radius:22px;text-align:center;padding:44px 20px;color:var(--muted)}.empty .big{font-size:3rem;margin-bottom:8px}.empty h3{margin:0 0 6px;color:var(--ink)}.empty p{margin:0}
.pagination{display:flex;justify-content:center;align-items:center;gap:10px;margin-top:25px;flex-wrap:wrap}.pagination a,.pagination span{background:#fff;border:1px solid var(--line);border-radius:12px;padding:9px 14px;font-weight:900;color:var(--green)}.pagination .current{background:var(--green);color:#fff;border-color:var(--green)}
.hint{background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px 22px;color:var(--muted);max-width:720px}.hint strong{color:var(--ink)}
.error{background:var(--pink);color:#9b3348;padding:14px 16px;border-radius:14px;font-weight:800}
footer{background:var(--dark);color:#fff;padding:24px 0}footer .wrap{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}footer small{color:#d0e1d8}
@media(max-width:800px){.word-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero:after{right:2%;font-size:3rem}}
@media(max-width:560px){.wrap{width:calc(100% - 28px)}.nav{min-height:65px}.navlinks a{padding:8px;font-size:.8rem}.brand{font-size:1rem}.mark{width:38px;height:38px}.hero{padding:26px 0}.hero:after{display:none}.section-head{align-items:start;flex-direction:column}.word-grid{grid-template-columns:1fr}.search-form input[type=search]{flex-basis:100%}.search-form button{width:100%}}
</style>
</head>
<body>
<header class="topbar"><div class="wrap nav">
<a class="brand" href="../../index.php"><span class="mark">📚</span><span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span></a>
<nav class="navlinks"><a href="../../index.php">⌂ Beranda</a><a href="../../kategori.php">▦ Kategori</a></nav>
</div></header>

<section class="hero"><div class="wrap">
<div class="crumb"><a href="../../index.php">Beranda</a> &nbsp;›&nbsp; Pencarian</div>
<span class="eyebrow">🔎 Cari kata dalam kamus</span>
<h1><?php if ($q !== ''): ?>Hasil untuk <span>"<?= e($q) ?>"</span><?php else: ?>Cari <span>kosakata</span> Cirebon<?php endif; ?></h1>
<form class="search-form" method="get" action="search.php">
<input type="search" name="q" value="<?= e($q) ?>" placeholder="Ketik kata dalam bahasa Indonesia atau Cirebon..." aria-label="Kata yang ingin dicari" required autofocus>
<button type="submit">Cari →</button>
</form>
<div class="direction" aria-label="Arah terjemahan">
<label class="<?= $arah === 'id-to-crb' ? 'is-active' : '' ?>"><input type="radio" name="arah" value="id-to-crb" <?= $arah === 'id-to-crb' ? 'checked' : '' ?>> 🇮🇩 Indonesia → Cirebon</label>
<label class="<?= $arah === 'crb-to-id' ? 'is-active' : '' ?>"><input type="radio" name="arah" value="crb-to-id" <?= $arah === 'crb-to-id' ? 'checked' : '' ?>> 🔁 Cirebon → Indonesia</label>
</div>
</div></section>

<main class="wrap">
<?php if ($error !== ''): ?>
<div class="error"><?= e($error) ?></div>
<?php elseif ($q === ''): ?>
<div class="hint">
<strong>Mulai mencari kata.</strong><br>
Ketik kata pada kolom di atas, lalu pilih arah terjemahan:
<ul style="margin:10px 0 0;padding-left:20px">
<li><b>Indonesia → Cirebon</b> — cari kata berdasarkan konsep/makna bahasa Indonesia.</li>
<li><b>Cirebon → Indonesia</b> — cari kata berdasarkan lema atau headword Cirebon.</li>
</ul>
</div>
<?php elseif ($total === 0): ?>
<div class="empty">
<div class="big">🧐</div>
<h3>Tidak ada hasil untuk "<?= e($q) ?>"</h3>
<p>Coba kata lain, periksa ejaan, atau ubah arah terjemahan.</p>
</div>
<?php else: ?>
<div class="section-head">
<div><div class="kicker">✨ Hasil pencarian</div><h2><?= number_format($total, 0, ',', '.') ?> kata ditemukan</h2></div>
<span class="count-pill">Halaman <?= $page ?> / <?= $totalPages ?></span>
</div>
<div class="word-grid">
<?php foreach ($words as $word): ?>
<a class="word-card" href="../../detail.php?id=<?= rawurlencode((string)$word['id_kandidat']) ?>">
<span class="tag"><?= e($word['nama_tema']) ?></span>
<strong><?= $arah === 'crb-to-id' ? highlight((string)$word['lema_cirebon'], $q) : e((string)$word['lema_cirebon']) ?></strong>
<span class="meaning"><?= $arah === 'id-to-crb' ? highlight((string)($word['konsep_indonesia'] ?? $word['makna'] ?? ''), $q) : e((string)($word['makna'] ?? $word['konsep_indonesia'] ?? '')) ?></span>
<span class="more">Lihat detail →</span>
</a>
<?php endforeach; ?>
</div>
<?php if ($totalPages > 1): ?>
<nav class="pagination" aria-label="Navigasi halaman">
<?php if ($page > 1): ?>
<a href="?<?= http_build_query(['q'=>$q, 'arah'=>$arah, 'page'=>$page-1]) ?>">← Sebelumnya</a>
<?php endif; ?>
<span class="current">Halaman <?= $page ?> / <?= $totalPages ?></span>
<?php if ($page < $totalPages): ?>
<a href="?<?= http_build_query(['q'=>$q, 'arah'=>$arah, 'page'=>$page+1]) ?>">Berikutnya →</a>
<?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</main>

<footer><div class="wrap"><strong>📚 Kamus Cirebon</strong><small>Belajar kata, merawat budaya. © <?= date('Y') ?></small></div></footer>
<script>
// Klik label arah → langsung submit form (UX: tidak perlu klik tombol Cari lagi)
document.querySelectorAll('.direction input[type=radio]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        var form = document.querySelector('.search-form');
        // Hanya submit jika q tidak kosong (hindari reload kosong)
        if (form && form.querySelector('input[name=q]').value.trim() !== '') {
            form.submit();
        }
    });
});
</script>
</body>
</html>
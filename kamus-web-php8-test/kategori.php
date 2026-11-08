<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Koneksi database belum tersedia. Periksa config/database.php.');
}

$selectedTheme = trim((string)($_GET['tema'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 18;
$offset = ($page - 1) * $perPage;

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
// KODE BARU (PHP 7 Compatible)
function themeEmoji(string $name): string {
    $n = mb_strtolower($name);
    if (strpos($n, 'alam') !== false) return '🏞️';
    if (strpos($n, 'hewan') !== false || strpos($n, 'binatang') !== false) return '🐃';
    if (strpos($n, 'tumbuh') !== false) return '🌿';
    if (strpos($n, 'manusia') !== false || strpos($n, 'keluarga') !== false) return '🧑‍🤝‍🧑';
    if (strpos($n, 'budaya') !== false) return '🎨';
    if (strpos($n, 'tubuh') !== false || strpos($n, 'kesehatan') !== false) return '🩺';
    if (strpos($n, 'kegiatan') !== false || strpos($n, 'tindakan') !== false) return '🏃';
    if (strpos($n, 'kata') !== false) return '💬';
    return '📚';
}

function themeColor(int $index): string {
    return ['mint','butter','blush','sky','lilac','peach'][$index % 6];
}

try {
    $themes = $pdo->query("
        SELECT t.nama_tema, COUNT(k.id_kandidat) AS jumlah
        FROM tema t
        LEFT JOIN kosakata k ON k.id_tema = t.id_tema
        GROUP BY t.id_tema, t.nama_tema
        ORDER BY t.nama_tema
    ")->fetchAll(PDO::FETCH_ASSOC);

    $themeExists = false;
    foreach ($themes as $theme) {
        if (mb_strtolower((string)$theme['nama_tema']) === mb_strtolower($selectedTheme)) {
            $selectedTheme = (string)$theme['nama_tema'];
            $themeExists = true;
            break;
        }
    }

    // Alihkan label singkat dari beranda ke nama tema yang benar di database.
    if (!$themeExists && $selectedTheme !== '') {
        $aliases = [
            'alam' => 'Alam, hewan, dan tumbuhan',
            'hewan' => 'Alam, hewan, dan tumbuhan',
            'tumbuhan' => 'Alam, hewan, dan tumbuhan',
            'kehidupan' => 'Kegiatan dan tindakan sehari-hari',
        ];
        $aliasKey = mb_strtolower($selectedTheme);
        if (isset($aliases[$aliasKey])) {
            foreach ($themes as $theme) {
                if (mb_strtolower((string)$theme['nama_tema']) === mb_strtolower($aliases[$aliasKey])) {
                    $selectedTheme = (string)$theme['nama_tema'];
                    $themeExists = true;
                    break;
                }
            }
        }
    }

    $totalWords = 0;
    $words = [];
    $totalPages = 1;
    if ($selectedTheme !== '') {
        if ($themeExists) {
            $count = $pdo->prepare("
                SELECT COUNT(*) FROM kosakata k
                JOIN tema t ON t.id_tema = k.id_tema
                WHERE t.nama_tema = :tema
                AND (:q = '' OR k.lema_cirebon ILIKE :search OR k.konsep_indonesia ILIKE :search OR k.makna ILIKE :search)
            ");
            $count->execute([':tema' => $selectedTheme, ':q' => $q, ':search' => '%' . $q . '%']);
            $totalWords = (int)$count->fetchColumn();
            $totalPages = max(1, (int)ceil($totalWords / $perPage));

            $stmt = $pdo->prepare("
                SELECT k.id_kandidat, k.lema_cirebon, k.konsep_indonesia, k.makna
                FROM kosakata k
                JOIN tema t ON t.id_tema = k.id_tema
                WHERE t.nama_tema = :tema
                AND (:q = '' OR k.lema_cirebon ILIKE :search OR k.konsep_indonesia ILIKE :search OR k.makna ILIKE :search)
                ORDER BY k.lema_cirebon
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':tema', $selectedTheme, PDO::PARAM_STR);
            $stmt->bindValue(':q', $q, PDO::PARAM_STR);
            $stmt->bindValue(':search', '%' . $q . '%', PDO::PARAM_STR);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $words = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Category page error: ' . $e->getMessage());
    exit('Terjadi masalah saat mengambil data kategori. Periksa struktur tabel tema dan kosakata.');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Jelajahi kosakata Bahasa Cirebon berdasarkan kategori.">
<title><?= $selectedTheme !== '' ? e($selectedTheme) . ' — ' : '' ?>Kategori — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#697970;--mint:#dff5e5;--pink:#ffe5eb;--blue:#dff3ff;--purple:#eee5ff;--line:#e5ece5;--shadow:0 10px 26px rgba(36,72,55,.08)}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.55}a{color:inherit;text-decoration:none}input,button{font:inherit}.wrap{width:min(1120px,calc(100% - 36px));margin:auto}
.topbar{background:#fff;border-bottom:1px solid var(--line)}.nav{min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:1.15rem;line-height:1.1}.mark{width:44px;height:44px;border-radius:15px;background:var(--yellow);display:grid;place-items:center;font-size:1.5rem}.brand em{color:#e99b00;font-style:normal}.brand small{display:block;font-size:.68rem;color:var(--muted);margin-top:4px}.navlinks{display:flex;gap:8px}.navlinks a{padding:10px 14px;border-radius:999px;font-size:.9rem;font-weight:800}.navlinks a:hover,.navlinks .active{background:var(--mint);color:var(--green)}
.hero{padding:42px 0 38px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);position:relative;overflow:hidden}.hero:after{content:"🌼";position:absolute;right:8%;top:20px;font-size:5rem;opacity:.5}.eyebrow{display:inline-block;background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 12px;color:var(--green);font-size:.82rem;font-weight:900}.crumb{margin-bottom:15px;color:var(--muted);font-size:.88rem;font-weight:700}.crumb a{color:var(--green)}h1{font-size:clamp(2.1rem,4vw,3.4rem);line-height:1.08;letter-spacing:-1.2px;margin:14px 0 9px}h1 span{color:#e99b00}.hero p{margin:0;color:#5b7066;max-width:620px}
main{padding:38px 0 64px}.section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:22px}.kicker{color:var(--green);font-weight:900;font-size:.87rem}h2{margin:4px 0 0;font-size:clamp(1.5rem,3vw,2.15rem);line-height:1.2}.category-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.category-card{display:flex;gap:16px;align-items:center;padding:22px;background:#fff;border:1px solid var(--line);border-radius:22px;box-shadow:0 5px 15px #234b3508;transition:transform .18s,box-shadow .18s}.category-card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}.emoji{display:grid;place-items:center;width:70px;height:70px;border-radius:22px;flex-shrink:0;font-size:2.2rem}.mint{background:#dff5e5}.butter{background:#fff0bf}.blush{background:#ffe5eb}.sky{background:#dff3ff}.lilac{background:#eee5ff}.peach{background:#ffead7}.category-card h3{margin:0;font-size:1.08rem}.category-card p{margin:4px 0 0;color:var(--muted);font-size:.86rem}.arrow{margin-left:auto;color:var(--green);font-weight:900;font-size:1.2rem}
.toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:20px}.toolbar input{flex:1;min-width:200px;border:1px solid #d8e5da;background:#fff;border-radius:13px;padding:12px 14px;outline-color:#8cc5a1}.toolbar button{border:0;background:var(--green);color:#fff;border-radius:13px;padding:12px 18px;font-weight:900;cursor:pointer}.backlink{font-weight:900;color:var(--green);padding:10px 0;display:inline-block}.word-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.word-card{display:block;background:#fff;border:1px solid var(--line);border-radius:19px;padding:19px;min-width:0;box-shadow:0 5px 14px #234b3507;transition:transform .18s,box-shadow .18s}.word-card:hover{transform:translateY(-3px);box-shadow:var(--shadow)}.word-card strong{display:block;font-size:1.3rem;color:var(--green);overflow-wrap:anywhere}.word-card .meaning{display:block;margin-top:4px;color:var(--muted);overflow-wrap:anywhere}.word-card .more{display:block;margin-top:14px;color:var(--green);font-weight:900;font-size:.86rem}.count{background:#fff0bf;padding:8px 13px;border-radius:999px;font-size:.84rem;font-weight:900;white-space:nowrap}.empty{background:#fff;border:2px dashed #d7e5d9;border-radius:22px;text-align:center;padding:40px 18px}.empty .big{font-size:3rem}.empty h3{margin:7px 0}.empty p{margin:0;color:var(--muted)}.pagination{display:flex;justify-content:center;gap:10px;margin-top:25px}.pagination a{background:#fff;border:1px solid var(--line);border-radius:12px;padding:9px 14px;font-weight:900;color:var(--green)}
footer{background:var(--dark);color:#fff;padding:24px 0}footer .wrap{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}footer small{color:#d0e1d8}
@media(max-width:800px){.category-grid,.word-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero:after{right:2%;font-size:3.5rem}}
@media(max-width:560px){.wrap{width:calc(100% - 28px)}.nav{min-height:65px}.navlinks a{padding:8px;font-size:.8rem}.brand{font-size:1rem}.mark{width:38px;height:38px}.hero{padding:28px 0}.hero:after{display:none}.section-head{align-items:start;flex-direction:column}.category-grid,.word-grid{grid-template-columns:1fr}.category-card{padding:16px}.emoji{width:60px;height:60px}.toolbar input{flex-basis:100%}}
</style>
</head>
<body>
<header class="topbar"><div class="wrap nav">
<a class="brand" href="index.php"><span class="mark">📚</span><span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span></a>
<nav class="navlinks"><a href="index.php">⌂ Beranda</a><a class="active" href="kategori.php">▦ Kategori</a></nav>
</div></header>
<section class="hero"><div class="wrap">
<div class="crumb"><a href="index.php">Beranda</a> &nbsp;›&nbsp; Kategori<?= $selectedTheme !== '' ? ' &nbsp;›&nbsp; ' . e($selectedTheme) : '' ?></div>
<span class="eyebrow">🌈 Belajar sesuai minatmu</span>
<?php if ($selectedTheme !== ''): ?>
<h1>Kategori <span><?= e($selectedTheme) ?></span></h1>
<p>Jelajahi kosakata pilihan dalam tema ini. Klik kata untuk melihat makna dan contoh kalimatnya.</p>
<?php else: ?>
<h1>Pilih kategori <span>favoritmu!</span></h1>
<p>Jelajahi kosakata Bahasa Cirebon berdasarkan tema, dari alam sampai kehidupan sehari-hari.</p>
<?php endif; ?>
</div></section>
<main class="wrap">
<?php if ($selectedTheme === ''): ?>
<div class="section-head"><div><div class="kicker">✨ Temukan topik seru</div><h2>Semua Kategori</h2></div><span class="count"><?= count($themes) ?> kategori</span></div>
<?php if (!$themes): ?><div class="empty"><div class="big">📚</div><h3>Belum ada kategori</h3><p>Pastikan data tabel tema sudah terisi.</p></div>
<?php else: ?><div class="category-grid">
<?php foreach ($themes as $i => $theme): $name = (string)$theme['nama_tema']; ?>
<a class="category-card" href="kategori.php?tema=<?= rawurlencode($name) ?>">
<span class="emoji <?= themeColor((int)$i) ?>"><?= themeEmoji($name) ?></span>
<span><h3><?= e($name) ?></h3><p><?= number_format((int)$theme['jumlah'],0,',','.') ?> kosakata</p></span><span class="arrow">→</span>
</a>
<?php endforeach; ?>
</div><?php endif; ?>
<?php else: ?>
<a class="backlink" href="kategori.php">← Kembali ke semua kategori</a>
<div class="section-head"><div><div class="kicker">📚 Daftar kosakata</div><h2><?= e($selectedTheme) ?></h2></div><span class="count"><?= number_format($totalWords,0,',','.') ?> kata</span></div>
<form class="toolbar" method="get" action="kategori.php">
<input type="hidden" name="tema" value="<?= e($selectedTheme) ?>">
<input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kata dalam kategori ini..." aria-label="Cari kata dalam kategori">
<button type="submit">Cari kata →</button>
</form>
<?php if (!$themeExists): ?>
<div class="empty"><div class="big">🧐</div><h3>Kategori belum ditemukan</h3><p>Pilih kategori yang tersedia dari daftar kategori.</p></div>
<?php elseif (!$words): ?>
<div class="empty"><div class="big">🌱</div><h3>Belum ada kata yang cocok</h3><p>Coba kata lain atau hapus pencarianmu.</p></div>
<?php else: ?>
<div class="word-grid">
<?php foreach ($words as $word): ?>
<a class="word-card" href="detail.php?id=<?= rawurlencode((string)$word['id_kandidat']) ?>">
<strong><?= e($word['lema_cirebon'] ?? '') ?></strong>
<span class="meaning"><?= e($word['makna'] ?: $word['konsep_indonesia'] ?: 'Makna belum tersedia') ?></span>
<span class="more">Lihat detail →</span>
</a>
<?php endforeach; ?>
</div>
<?php if ($totalPages > 1): ?><nav class="pagination">
<?php if ($page > 1): ?><a href="?<?= http_build_query(['tema'=>$selectedTheme,'q'=>$q,'page'=>$page-1]) ?>">← Sebelumnya</a><?php endif; ?>
<?php if ($page < $totalPages): ?><a href="?<?= http_build_query(['tema'=>$selectedTheme,'q'=>$q,'page'=>$page+1]) ?>">Berikutnya →</a><?php endif; ?>
</nav><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</main>
<footer><div class="wrap"><strong>📚 Kamus Cirebon</strong><small>Belajar kata, merawat budaya. © <?= date('Y') ?></small></div></footer>
</body></html>

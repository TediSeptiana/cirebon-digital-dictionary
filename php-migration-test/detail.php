<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Koneksi database belum tersedia. Periksa config/database.php.');
}

$id = trim((string)($_GET['id'] ?? ''));
if ($id === '') {
    http_response_code(400);
    exit('ID kosakata tidak diberikan. Buka halaman ini melalui hasil pencarian.');
}

$notFound = false;
$word = null;
$examples = [];
$related = [];

try {
    $stmt = $pdo->prepare("
        SELECT k.id_kandidat, k.konsep_indonesia, k.lema_cirebon,
               k.makna, k.headword_asal, k.relation, k.catatan,
               t.nama_tema, k.qc_score, k.qc_status_detail
        FROM kosakata k
        LEFT JOIN tema t ON t.id_tema = k.id_tema
        WHERE k.id_kandidat = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $word = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$word) {
        http_response_code(404);
        $notFound = true;
    } else {
        $exampleStmt = $pdo->prepare("
            SELECT contoh_cirebon, terjemahan_contoh, status_contoh
            FROM contoh
            WHERE id_kandidat = :id
            ORDER BY id_contoh
        ");
        $exampleStmt->execute([':id' => $id]);
        $examples = $exampleStmt->fetchAll(PDO::FETCH_ASSOC);

        $relatedStmt = $pdo->prepare("
            SELECT id_kandidat, konsep_indonesia, lema_cirebon, makna
            FROM kosakata
            WHERE id_kandidat <> :id
              AND (
                (headword_asal IS NOT NULL AND headword_asal <> ''
                 AND headword_asal = :headword)
                OR (konsep_indonesia IS NOT NULL
                    AND konsep_indonesia = :concept)
              )
            ORDER BY konsep_indonesia
            LIMIT 4
        ");
        $relatedStmt->execute([
            ':id' => $id,
            ':headword' => $word['headword_asal'] ?? '',
            ':concept' => $word['konsep_indonesia'] ?? ''
        ]);
        $related = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Word detail error: ' . $e->getMessage());
    exit('Terjadi masalah saat mengambil detail kosakata. Periksa struktur tabel database.');
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Ganti placeholder -- dan == di dalam teks contoh dengan kata pengganti
 * (headword_asal atau lema_cirebon). Spasi di sekitar placeholder dirapikan.
 */
function bersihkan_placeholder(?string $text, ?string $pengganti): string {
    $text = (string)($text ?? '');
    $pengganti = trim((string)($pengganti ?? ''));

    if ($pengganti === '' || $text === '') {
        return $text;
    }

    $hasil = preg_replace_callback(
        '/\s*(?:--|==)\s*/u',
        function() use ($pengganti) {
            return ' ' . $pengganti . ' ';
        },
        $text
    );

    if ($hasil === null) {
        return $text; // regex gagal, kembalikan teks asli
    }

    $hasil = preg_replace('/\s+/u', ' ', $hasil);
    return trim((string)$hasil);
}

// Tentukan kata pengganti: headword_asal dulu, fallback ke lema_cirebon
$kataPengganti = '';
if (!$notFound && is_array($word)) {
    $kataPengganti = trim((string)($word['headword_asal'] ?? ''));
    if ($kataPengganti === '') {
        $kataPengganti = trim((string)($word['lema_cirebon'] ?? ''));
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= !$notFound ? e($word['lema_cirebon']) . ' — Kamus Cirebon' : 'Kata tidak ditemukan — Kamus Cirebon' ?></title>
<script src="https://cdn.jsdelivr.net/npm/carakanjs@1.2.1/dist/umd/index.min.js"></script>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#697970;--mint:#e3f6e9;--pink:#ffe5eb;--blue:#dff3ff;--purple:#eee4ff;--line:#e5ece5;--shadow:0 12px 28px rgba(36,72,55,.08)}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.6}a{color:inherit;text-decoration:none}.wrap{width:min(1000px,calc(100% - 32px));margin:auto}.top{background:#fff;border-bottom:1px solid var(--line)}.nav{min-height:72px;display:flex;justify-content:space-between;align-items:center;gap:16px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:1.15rem;line-height:1.15}.mark{width:44px;height:44px;border-radius:15px;background:var(--yellow);display:grid;place-items:center;font-size:1.5rem}.brand em{font-style:normal;color:#e99b00}.brand small{display:block;color:var(--muted);font-size:.68rem;margin-top:4px}.nav a.back{padding:9px 14px;border-radius:999px;background:var(--mint);color:var(--green);font-weight:900;font-size:.9rem}.hero{background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);padding:30px 0 40px;position:relative;overflow:hidden}.crumb{font-size:.88rem;color:var(--muted);font-weight:700}.crumb a{color:var(--green)}.word-panel{margin-top:20px;background:#fff;border:1px solid #e8eee7;border-radius:28px;padding:clamp(22px,5vw,42px);box-shadow:var(--shadow);position:relative;z-index:1}.badge{display:inline-block;background:var(--mint);color:var(--green);border-radius:999px;padding:6px 12px;font-weight:900;font-size:.8rem}.word-top{display:flex;justify-content:space-between;align-items:start;gap:18px}.word-top h1{font-size:clamp(2.5rem,6vw,4.5rem);line-height:1.05;letter-spacing:-1.5px;margin:14px 0 6px;overflow-wrap:anywhere}.concept{font-size:1.15rem;color:var(--muted);margin:0}.book-icon{font-size:clamp(3.5rem,8vw,6rem);background:#fff0bf;border-radius:28px;width:clamp(88px,15vw,140px);height:clamp(88px,15vw,140px);display:grid;place-items:center;flex-shrink:0;transform:rotate(4deg)}.meaning{border-left:5px solid var(--yellow);padding:12px 16px;margin-top:25px;background:#fffaf0;border-radius:0 15px 15px 0}.meaning small,.label{font-size:.76rem;letter-spacing:.7px;text-transform:uppercase;font-weight:900;color:var(--green)}.meaning p{font-size:1.2rem;font-weight:800;margin:4px 0 0}.content{padding:35px 0 60px}.section-title{font-size:1.6rem;margin:0 0 16px}.examples{display:grid;gap:14px}.example{background:#fff;border:1px solid var(--line);border-radius:20px;padding:20px;box-shadow:0 5px 14px #234b3508}.example .label{display:block;margin-bottom:6px}.example .crb{font-size:1.12rem;font-weight:800;margin:0 0 6px}.example .carakan{font-size:1.2rem;line-height:1.9;margin:6px 0;color:var(--dark);overflow-wrap:anywhere}.example .idn{color:var(--muted);margin:0}.empty-example{background:#fff;border:2px dashed #d7e5d9;border-radius:18px;padding:22px;color:var(--muted)}.meta-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:28px}.meta{padding:16px;border-radius:17px;background:var(--mint)}.meta:nth-child(2){background:var(--blue)}.meta:nth-child(3){background:var(--purple)}.meta small{display:block;color:var(--muted);font-weight:800}.meta strong{display:block;margin-top:4px;overflow-wrap:anywhere}.related{margin-top:36px}.related-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.related-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:15px}.related-card strong{display:block;color:var(--green);font-size:1.15rem}.related-card small{color:var(--muted)}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:25px}.btn{display:inline-block;padding:11px 16px;border-radius:12px;font-weight:900;background:var(--green);color:#fff}.btn.alt{background:var(--yellow);color:#3b321b}footer{background:var(--dark);color:#fff;padding:23px 0}footer .wrap{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}footer small{color:#d0e1d8}.notfound{text-align:center;padding:60px 18px}.notfound .emoji{font-size:4rem}.notfound h1{margin-bottom:8px}@media(max-width:650px){.nav{min-height:65px}.word-top{gap:10px}.word-top h1{font-size:2.4rem}.book-icon{width:76px;height:76px;font-size:2.6rem;border-radius:20px}.meta-grid{grid-template-columns:1fr}.related-grid{grid-template-columns:repeat(2,1fr)}.word-panel{border-radius:22px}.hero{padding-top:22px}}
.aksara-wrap{margin-top:6px;padding:10px 12px;background:#f4f0ff;border:1px solid #e4daff;border-radius:12px}
.aksara-wrap .aksara-label{display:block;font-size:.68rem;letter-spacing:.7px;text-transform:uppercase;font-weight:900;color:#6a4bb3;margin-bottom:2px}
.aksara-wrap .aksara-text{font-family:"Noto Sans Javanese","Noto Sans Java",sans-serif;font-size:1.35rem;line-height:1.9;color:#2b1f4d;overflow-wrap:anywhere;word-break:break-word}
.aksara-wrap.is-empty{display:none}
.aksara-wrap.is-error{background:#fff4f4;border-color:#ffd6d6}
.aksara-wrap.is-error .aksara-label{color:#b34b4b}
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Javanese&display=swap" rel="stylesheet">

<script>
  // Loader CarakanJS dengan fallback CDN
  (function () {
    var cdns = [
      'https://cdn.jsdelivr.net/npm/carakanjs@1.2.1/dist/umd/index.min.js',
      'https://unpkg.com/carakanjs@1.2.1/dist/umd/index.min.js',
      'https://cdn.jsdelivr.net/npm/carakanjs/dist/umd/index.min.js'
    ];
    var i = 0;
    function next() {
      if (i >= cdns.length) {
        window.__carakanFailed = true;
        console.warn('CarakanJS gagal dimuat dari semua CDN.');
        return;
      }
      var s = document.createElement('script');
      s.src = cdns[i++];
      s.onload = function () { window.__carakanLoaded = true; };
      s.onerror = function () { s.remove(); next(); };
      document.head.appendChild(s);
    }
    next();
  })();
</script>
</head>
<body>
<header class="top"><div class="wrap nav">
<a class="brand" href="index.php"><span class="mark">📚</span><span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span></a>
<a class="back" href="javascript:history.back()">← Kembali</a>
</div></header>
<?php if ($notFound): ?>
<main class="wrap notfound"><div class="emoji">🧐</div><h1>Kata belum ditemukan</h1><p>Periksa kembali kata yang dipilih atau cari kosakata lain.</p><a class="btn" href="index.php">Kembali ke beranda</a></main>
<?php else: ?>
<section class="hero"><div class="wrap">
<div class="crumb"><a href="index.php">Beranda</a> &nbsp;›&nbsp; <a href="features/pencarian/search.php">Pencarian</a> &nbsp;›&nbsp; Detail kata</div>
<article class="word-panel">
<div class="word-top">
  <div>
    <span class="badge"><?= e($word['nama_tema'] ?? 'Tanpa tema') ?></span>
    <h1><?= e($word['lema_cirebon'] ?? '') ?></h1>
    <div class="aksara-wrap" id="aksara-lema-wrap">
  <span class="aksara-label">Aksara Carakan</span>
  <div class="aksara-text" id="aksara-lema"
       data-carakan="<?= e($word['lema_cirebon'] ?? '') ?>"
       data-latin="<?= e($word['lema_cirebon'] ?? '') ?>"></div>
</div>
    <p class="concept">Bahasa Indonesia: <strong><?= e($word['konsep_indonesia'] ?? '') ?></strong></p>
  </div>
  <div class="book-icon" aria-hidden="true">📖</div>
</div>
<div class="meaning"><small>Makna kata</small><p><?= e($word['makna'] ?: $word['konsep_indonesia'] ?: 'Makna belum tersedia') ?></p></div>
<div class="meta-grid">
<div class="meta"><small>ID kosakata</small><strong><?= e($word['id_kandidat']) ?></strong></div>
<div class="meta"><small>Headword asal</small><strong><?= e($word['headword_asal'] ?? '—') ?></strong></div>
<div class="meta"><small>Skor QC</small><strong><?= $word['qc_score'] !== null ? e((string)$word['qc_score']) : 'Belum tersedia' ?></strong></div>
</div>
<?php if (!empty($word['catatan'])): ?><div style="margin-top:18px;color:var(--muted);font-size:.9rem"><strong>Catatan data:</strong> <?= e($word['catatan']) ?></div><?php endif; ?>
<div class="actions"><a class="btn" href="features/pencarian/search.php?q=<?= rawurlencode((string)$word['konsep_indonesia']) ?>">Cari kata terkait →</a><a class="btn alt" href="features/pencarian/search.php">Jelajahi kata lainnya</a></div>
</article>
</div></section>
<main class="wrap content">
<h2 class="section-title">💬 Contoh dalam kalimat</h2>
<?php if (!$examples): ?>
  <div class="empty-example">Belum ada contoh kalimat untuk kosakata ini.</div>
<?php else: ?>
  <div class="examples">
  <?php foreach ($examples as $ex):
      $contohAsli   = (string)($ex['contoh_cirebon'] ?? '');
      $contohBersih = bersihkan_placeholder($contohAsli, $kataPengganti);
  ?>
    <article class="example">
      <span class="label">Bahasa Cirebon</span>
      <p class="crb"><?= e($contohBersih) ?></p><div class="aksara-wrap aksara-contoh">
  <span class="aksara-label">Aksara Carakan</span>
  <div class="aksara-text"
       data-carakan="<?= e($contohBersih) ?>"
       data-latin="<?= e($contohBersih) ?>"></div>
</div>
      <?php if (!empty($ex['terjemahan_contoh'])): ?>
        <span class="label">Terjemahan Indonesia</span>
        <p class="idn"><?= e($ex['terjemahan_contoh']) ?></p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if (!empty($related)): ?><section class="related"><h2 class="section-title">🌱 Kata yang mungkin berkaitan</h2><div class="related-grid"><?php foreach ($related as $r): ?><a class="related-card" href="detail.php?id=<?= rawurlencode((string)$r['id_kandidat']) ?>"><strong><?= e($r['lema_cirebon']) ?></strong><small><?= e($r['makna'] ?: $r['konsep_indonesia']) ?></small></a><?php endforeach; ?></div></section><?php endif; ?>
</main>
<?php endif; ?>
<footer><div class="wrap"><strong>📚 Kamus Cirebon</strong><small>Belajar kata, merawat budaya. © <?= date('Y') ?></small></div></footer>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function getConverter() {
    // Coba beberapa bentuk ekspor yang umum dari CarakanJS
    if (typeof window.toJavanese === 'function') return window.toJavanese;
    if (window.carakanjs) {
      if (typeof window.carakanjs.toJavanese === 'function') return window.carakanjs.toJavanese;
      if (typeof window.carakanjs.default?.toJavanese === 'function') return window.carakanjs.default.toJavanese;
    }
    if (window.carakan) {
      if (typeof window.carakan.toJavanese === 'function') return window.carakan.toJavanese;
      if (typeof window.carakan.default?.toJavanese === 'function') return window.carakan.default.toJavanese;
    }
    return null;
  }

  function tampilkanAsli(el) {
    // Kalau gagal, tampilkan Latin apa adanya + tandai error
    el.textContent = el.dataset.latin || '';
    var wrap = el.closest('.aksara-wrap');
    if (wrap) wrap.classList.add('is-error');
  }

  function konversiSemua() {
    var converter = getConverter();
    if (!converter) return false;

    document.querySelectorAll('[data-carakan]').forEach(function (el) {
      var latin = el.dataset.carakan || '';
      if (!latin.trim()) {
        var wrapKosong = el.closest('.aksara-wrap');
        if (wrapKosong) wrapKosong.classList.add('is-empty');
        return;
      }
      try {
        var hasil = converter(latin);
        if (typeof hasil === 'string' && hasil.trim() !== '') {
          el.textContent = hasil;
        } else {
          tampilkanAsli(el);
        }
      } catch (err) {
        console.warn('Gagal transliterasi:', latin, err);
        tampilkanAsli(el);
      }
    });
    return true;
  }

  // Coba langsung; jika CarakanJS belum siap, pantau sampai siap (maks 3 detik)
  if (konversiSemua()) return;

  var attempts = 0;
  var timer = setInterval(function () {
    attempts++;
    if (konversiSemua() || attempts > 30) {
      clearInterval(timer);
      if (attempts > 30) {
        document.querySelectorAll('[data-carakan]').forEach(tampilkanAsli);
      }
    }
  }, 100);
});
</script>
</body>
</html>
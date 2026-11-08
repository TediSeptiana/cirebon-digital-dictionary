<?php
// Beranda Kamus Digital Cirebon — PHP Native.
require_once __DIR__ . '/config/database.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Koneksi database belum tersedia. Periksa config/database.php.');
}

$kata = isset($_GET['q']) ? trim($_GET['q']) : '';

$themes = [];
$words = [];
$total_kosakata = 0;
$total_tema = 0;
$dataError = false;

// Helper untuk Emoji & Warna
// GANTI YANG LAMA DENGAN INI (PHP 7 Compatible)
function themeEmoji(string $name): string {
    $n = mb_strtolower($name);
    if (strpos($n, 'alam') !== false) return '🏞️';
    if (strpos($n, 'hewan') !== false || strpos($n, 'binatang') !== false) return '🐃';
    if (strpos($n, 'tumbuh') !== false) return '🌿';
    if (strpos($n, 'manusia') !== false || strpos($n, 'keluarga') !== false) return '🧑‍🤝‍🧑';
    if (strpos($n, 'budaya') !== false) return '🎨';
    if (strpos($n, 'kegiatan') !== false || strpos($n, 'tindakan') !== false) return '🏃';
    if (strpos($n, 'kata') !== false) return '💬';
    return '📚';
}
function themeColor(int $index): string {
    return ['mint','butter','blush','sky','lilac','peach'][$index % 6];
}

try {
    // Ambil 6 tema dengan jumlah kata terbanyak
    $themes = $pdo->query("
        SELECT t.nama_tema, COUNT(k.id_kandidat) AS jumlah
        FROM tema t
        LEFT JOIN kosakata k ON k.id_tema = t.id_tema
        GROUP BY t.id_tema, t.nama_tema
        ORDER BY jumlah DESC, t.nama_tema ASC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Ambil 4 kosakata acak untuk pilihan
    $words = $pdo->query("
        SELECT k.id_kandidat, k.lema_cirebon, k.konsep_indonesia, k.makna, t.nama_tema
        FROM kosakata k
        LEFT JOIN tema t ON t.id_tema = k.id_tema
        ORDER BY RANDOM()
        LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Hitung total untuk statistik
    $total_kosakata = (int)$pdo->query("SELECT COUNT(*) FROM kosakata")->fetchColumn();
    $total_tema = (int)$pdo->query("SELECT COUNT(*) FROM tema")->fetchColumn();

} catch (Throwable $e) {
    error_log("Homepage DB error: " . $e->getMessage());
    $dataError = true;
    http_response_code(503);
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Jelajahi kosakata Bahasa Cirebon dengan cara yang menyenangkan.">
  <title>Kamus Cirebon — Ayo Jelajahi!</title>
  <style>
    :root {
      --green: #176b55; --green-dark: #124b3d; --mint: #e3f6e9;
      --yellow: #ffbf36; --coral: #ff786d; --blue: #dff3ff;
      --pink: #ffe5eb; --purple: #eee4ff; --cream: #fffaf0;
      --ink: #203a32; --muted: #66756e; --white: #fff;
      --shadow: 0 12px 28px rgba(36, 72, 55, .09);
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; color: var(--ink); background: var(--cream); font-family: "Trebuchet MS", Arial, sans-serif; line-height: 1.55; }
    a { color: inherit; text-decoration: none; }
    button, input, select { font: inherit; }
    .wrap { width: min(1160px, calc(100% - 40px)); margin: auto; }
    .topbar { position: sticky; top: 0; z-index: 10; background: rgba(255,255,255,.94); backdrop-filter: blur(12px); border-bottom: 1px solid #e9eee8; }
    .nav { min-height: 76px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 900; font-size: 1.22rem; line-height: 1.1; }
    .brand-mark { width: 45px; height: 45px; border-radius: 15px; background: var(--yellow); display: grid; place-items: center; font-size: 1.6rem; transform: rotate(-5deg); }
    .brand small { display: block; color: var(--muted); font-size: .68rem; font-weight: 600; margin-top: 4px; }
    .brand span em { color: #f4a900; font-style: normal; }
    .nav-links { display: flex; align-items: center; gap: 8px; }
    .nav-links a { padding: 10px 15px; border-radius: 999px; font-weight: 700; font-size: .92rem; }
    .nav-links a:hover, .nav-links .active { background: var(--mint); color: var(--green); }
    .nav-links .admin-link { background: var(--yellow); color: #3d321b; }
    .menu-toggle { display: none; border: 0; background: var(--mint); border-radius: 12px; padding: 9px 12px; }
    .hero { position: relative; overflow: hidden; padding: 66px 0 72px; background: linear-gradient(135deg, #dff7ff 0%, #f3fbff 43%, #fff1cb 100%); }
    .hero:before, .hero:after { content: ""; position: absolute; border-radius: 50%; pointer-events: none; }
    .hero:before { width: 310px; height: 310px; left: -120px; bottom: -190px; background: #bde9cf; }
    .hero:after { width: 250px; height: 250px; right: -90px; top: -100px; background: #ffe08a; opacity: .75; }
    .hero-grid { position: relative; z-index: 1; display: grid; grid-template-columns: 1.15fr .85fr; gap: 40px; align-items: center; }
    .eyebrow { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e5efe8; padding: 7px 13px; border-radius: 999px; color: var(--green); font-weight: 800; font-size: .83rem; }
    h1 { margin: 18px 0 16px; font-size: clamp(2.4rem, 5vw, 4.35rem); line-height: 1.04; letter-spacing: -2px; }
    h1 .highlight { color: #e99b00; text-shadow: 2px 3px 0 #ffdfa0; }
    .hero-copy { max-width: 570px; color: #50665d; font-size: 1.08rem; }
    .search-box { display: flex; gap: 8px; margin-top: 26px; padding: 8px; background: #fff; border: 2px solid #e9f0e9; border-radius: 19px; box-shadow: var(--shadow); }
    .search-box input { min-width: 0; flex: 1; padding: 13px 12px; border: 0; outline: 0; background: transparent; }
    .search-box button { border: 0; border-radius: 13px; background: var(--green); color: white; font-weight: 800; padding: 13px 22px; cursor: pointer; }
    .search-box button:hover { background: var(--green-dark); transform: translateY(-1px); }
    .direction { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 13px; }
    .direction label { cursor: pointer; border: 1px solid #d4dfd6; background: rgba(255,255,255,.75); padding: 8px 13px; border-radius: 999px; font-size: .85rem; font-weight: 700; }
    .direction input { accent-color: var(--green); }
    .hero-art { min-height: 310px; position: relative; display: grid; place-items: center; }
    .art-cloud { position: absolute; width: 190px; height: 65px; background: white; opacity: .8; border-radius: 60px; }
    .art-cloud:before, .art-cloud:after { content: ""; position: absolute; background: inherit; border-radius: 50%; }
    .art-cloud:before { width: 70px; height: 70px; left: 25px; top: -28px; }
    .art-cloud:after { width: 95px; height: 95px; right: 25px; top: -45px; }
    .cloud-one { top: 45px; left: 0; transform: scale(.7); }
    .cloud-two { bottom: 42px; right: -8px; transform: scale(.55); }
    .book-scene { width: min(100%, 380px); aspect-ratio: 1 / .83; position: relative; display: grid; place-items: center; }
    .sun { position: absolute; right: 24px; top: 2px; width: 90px; height: 90px; border-radius: 50%; background: #ffcf4f; box-shadow: 0 0 0 15px #ffcf4f33; }
    .big-book { z-index: 1; width: 215px; height: 190px; border-radius: 25px 25px 30px 30px; background: var(--green); color: white; display: grid; place-items: center; text-align: center; font-size: 4.6rem; box-shadow: 10px 14px 0 #0c4938; transform: rotate(-6deg); border: 5px solid #fff; }
    .big-book small { display: block; font-size: 1rem; font-weight: 900; margin-top: -28px; }
    .float { position: absolute; z-index: 2; display: grid; place-items: center; width: 72px; height: 72px; border-radius: 22px; background: white; box-shadow: var(--shadow); font-size: 2.2rem; }
    .float-one { top: 35px; left: 36px; transform: rotate(-10deg); }
    .float-two { bottom: 12px; left: 40px; background: #ffe8ec; transform: rotate(8deg); }
    .float-three { bottom: 18px; right: 20px; background: #fff0c5; transform: rotate(-8deg); }
    section { padding: 62px 0; }
    .section-head { display: flex; justify-content: space-between; align-items: end; gap: 18px; margin-bottom: 24px; }
    .kicker { color: var(--green); font-weight: 900; font-size: .88rem; }
    h2 { margin: 5px 0 0; font-size: clamp(1.7rem, 3vw, 2.45rem); line-height: 1.15; letter-spacing: -.8px; }
    .section-link { white-space: nowrap; border: 1px solid #c7d9cc; border-radius: 999px; padding: 9px 14px; font-weight: 800; font-size: .86rem; background: white; }
    .section-link:hover { background: var(--mint); }
    .category-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; }
    .category { min-height: 155px; padding: 18px 12px; text-align: center; border-radius: 22px; transition: transform .2s, box-shadow .2s; display: flex; flex-direction: column; justify-content: center; align-items: center; }
    .category:hover, .word-card:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
    .category .emoji { display: block; font-size: 2.5rem; margin-bottom: 8px; }
    .category strong { display: block; font-size: .98rem; }
    .category small { display: block; color: #64766c; margin-top: 3px; }
    .mint { background: #dff5e5; } .butter { background: #fff0bf; } .blush { background: #ffe5eb; }
    .sky { background: #dff3ff; } .lilac { background: #eee5ff; } .peach { background: #ffead7; }
    .words-section { background: #eff8e9; position: relative; overflow: hidden; }
    .word-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; }
    .word-card { background: white; border: 1px solid #edf0e9; padding: 18px; border-radius: 19px; box-shadow: 0 5px 14px #234b3510; transition: transform .2s, box-shadow .2s; display: flex; flex-direction: column;}
    .tag { display: inline-block; border-radius: 999px; padding: 4px 9px; font-size: .72rem; font-weight: 900; background: var(--mint); color: var(--green); align-self: flex-start; }
    .word-card h3 { margin: 12px 0 0; font-size: 1.45rem; }
    .word-card p { margin: 2px 0 0; color: var(--muted); font-size: .92rem; }
    .word-card .word-emoji { float: right; font-size: 2rem; margin-top: -10px;}
    .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 38px 0; }
    .stat { display: flex; align-items: center; justify-content: center; gap: 12px; }
    .stat-icon { display: grid; place-items: center; width: 50px; height: 50px; border-radius: 16px; background: var(--green); color: white; font-size: 1.4rem; }
    .stat strong { display: block; font-size: 1.3rem; } .stat small { color: var(--muted); }
    footer { background: var(--green-dark); color: white; padding: 28px 0; }
    .footer-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    footer .brand small { color: #d2e4d9; } .footer-links { display: flex; gap: 18px; flex-wrap: wrap; font-size: .9rem; }
    .copyright { color: #c7d9d0; font-size: .8rem; }
    @media (max-width: 900px) {
      .hero-grid { grid-template-columns: 1fr; gap: 10px; }
      .hero-art { min-height: 250px; }
      .category-grid { grid-template-columns: repeat(3, 1fr); }
      .word-grid { grid-template-columns: repeat(2, 1fr); }
      .stats { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 620px) {
      .wrap { width: min(100% - 28px, 1160px); }
      .nav { min-height: 66px; flex-wrap: wrap; }
      .menu-toggle { display: block; }
      .nav-links { display: none; width: 100%; padding: 0 0 14px; flex-direction: column; align-items: stretch; }
      .nav-links.open { display: flex; }
      .nav-links a { text-align: center; }
      .brand { font-size: 1.05rem; }
      .brand-mark { width: 39px; height: 39px; }
      .hero { padding: 44px 0 35px; }
      h1 { letter-spacing: -1px; }
      .hero-copy { font-size: 1rem; }
      .search-box { flex-wrap: wrap; }
      .search-box input { flex-basis: 100%; padding: 10px; }
      .search-box button { width: 100%; }
      .hero-art { min-height: 230px; }
      .big-book { width: 170px; height: 150px; font-size: 3.8rem; }
      .float { width: 58px; height: 58px; font-size: 1.8rem; }
      section { padding: 44px 0; }
      .section-head { align-items: start; flex-direction: column; }
      .category-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
      .category { min-height: 140px; }
      .word-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
      .word-card { padding: 14px; }
      .word-card h3 { font-size: 1.2rem; }
      .stats { gap: 22px 10px; }
      .stat { justify-content: start; gap: 8px; }
      .stat-icon { width: 40px; height: 40px; font-size: 1.1rem; }
      .stat strong { font-size: 1.05rem; }
      .footer-inner { align-items: start; flex-direction: column; }
    }
  </style>
</head>
<body>
<header class="topbar">
  <div class="wrap nav">
    <a class="brand" href="index.php" aria-label="Kamus Cirebon beranda">
      <span class="brand-mark">📚</span>
      <span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span>
    </a>
    <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="navLinks">☰ Menu</button>
    <nav class="nav-links" id="navLinks">
      <a class="active" href="index.php">⌂ Beranda</a>
      <a href="kategori.php">▦ Kategori</a>
      <a href="#tentang">ⓘ Tentang</a>
      <a class="admin-link" href="features/admin/dashboard.php">♙ Masuk Admin</a>
    </nav>
  </div>
</header>

<main>
  <?php if ($dataError): ?>
  <div class="wrap" style="margin-top:20px"><div style="background:#ffe5eb;color:#9b3348;padding:14px 18px;border-radius:14px;font-weight:800">Sebagian data beranda tidak dapat dimuat karena masalah pada server. Silakan coba beberapa saat lagi atau hubungi administrator.</div></div>
  <?php endif; ?>
  <section class="hero">
    <div class="wrap hero-grid">
      <div>
        <span class="eyebrow">✨ Ayo jelajahi bahasa daerah!</span>
        <h1>Temukan Kata dalam <span class="highlight">Bahasa Cirebon</span></h1>
        <p class="hero-copy">Belajar mengenal dan melestarikan bahasa Cirebon dengan cara yang mudah, menyenangkan, dan interaktif.</p>
        
        <form action="features/pencarian/search.php" method="get">
          <div class="search-box">
            <span aria-hidden="true" style="align-self:center;padding-left:9px;font-size:1.2rem">🔎</span>
            <input type="search" name="q" value="<?= htmlspecialchars($kata, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ketik kata dalam bahasa Indonesia atau Cirebon..." aria-label="Kata yang ingin dicari" required>
            <button type="submit">Cari kata →</button>
          </div>
          <div class="direction" aria-label="Arah terjemahan">
            <label><input type="radio" name="arah" value="id-to-crb" checked> 🇮🇩 Indonesia → Cirebon</label>
            <label><input type="radio" name="arah" value="crb-to-id"> 🔁 Cirebon → Indonesia</label>
          </div>
        </form>
      </div>
      <div class="hero-art" aria-label="Ilustrasi buku belajar bahasa Cirebon">
        <div class="art-cloud cloud-one"></div><div class="art-cloud cloud-two"></div>
        <div class="book-scene">
          <div class="sun"></div>
          <div class="float float-one">🌼</div>
          <div class="float float-two">🦋</div>
          <div class="float float-three">🌱</div>
          <div class="big-book">📖<small>Ayo maca!</small></div>
        </div>
      </div>
    </div>
  </section>

  <section id="kategori">
    <div class="wrap">
      <div class="section-head">
        <div><div class="kicker">🌟 Jelajahi berdasarkan tema</div><h2>Pilih Kategori yang Kamu Suka</h2></div>
        <a class="section-link" href="kategori.php">Lihat semua kategori →</a>
      </div>
      <div class="category-grid">
        <?php if ($dataError): ?>
            <p style="grid-column: 1/-1; text-align: center; color: #9b3348;">Data kategori tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.</p>
        <?php elseif (!empty($themes)): ?>
          <?php foreach ($themes as $i => $theme): ?>
            <a class="category <?= themeColor($i) ?>" href="kategori.php?tema=<?= rawurlencode($theme['nama_tema']) ?>">
              <span class="emoji"><?= themeEmoji($theme['nama_tema']) ?></span>
              <strong><?= htmlspecialchars($theme['nama_tema']) ?></strong>
              <small><?= number_format((int)$theme['jumlah'],0,',','.') ?> kata</small>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1/-1; text-align: center; color: var(--muted);">Belum ada data kategori di database.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="words-section" id="kosakata">
    <div class="wrap">
      <div class="section-head">
        <div><div class="kicker">💛 Kosakata pilihan</div><h2>Yuk, Kenalan dengan Beberapa Kata!</h2></div>
        <a class="section-link" href="features/pencarian/search.php">Jelajahi kosakata →</a>
      </div>
      <div class="word-grid">
        <?php if ($dataError): ?>
            <p style="grid-column: 1/-1; text-align: center; color: #9b3348;">Data kosakata tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.</p>
        <?php elseif (!empty($words)): ?>
          <?php foreach ($words as $word): ?>
            <a class="word-card" href="detail.php?id=<?= rawurlencode((string)$word['id_kandidat']) ?>">
              <span class="tag"><?= htmlspecialchars($word['nama_tema'] ?? 'Tanpa tema') ?></span>
              <span class="word-emoji">📖</span>
              <h3><?= htmlspecialchars($word['lema_cirebon']) ?></h3>
              <p><?= htmlspecialchars($word['makna'] ?: $word['konsep_indonesia'] ?: 'Makna belum tersedia') ?></p>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1/-1; text-align: center; color: var(--muted);">Belum ada data kosakata di database.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section id="tentang" style="padding:50px 0 38px">
    <div class="wrap" style="margin-bottom: 40px;">
      <div style="background: #fff; border-radius: 22px; padding: 35px; box-shadow: var(--shadow); max-width: 800px; margin: 0 auto; text-align: center; border: 1px solid #edf0e9;">
        <div class="kicker" style="margin-bottom: 10px;">📖 Sekilas Tentang</div>
        <h2 style="margin-top: 0; color: var(--green); margin-bottom: 15px;">Apa itu Kamus Cirebon?</h2>
        <p style="color: var(--muted); font-size: 1.05rem; line-height: 1.7; margin-bottom: 0;">
          Kamus Cirebon adalah platform digital yang didedikasikan untuk melestarikan dan memperkenalkan Bahasa Cirebon kepada generasi muda. 
          Dengan semangat <em>"Leluhur, Luhung, Lestari"</em>, kami mengumpulkan kosakata, makna, dan contoh kalimat sehari-hari agar kekayaan budaya ini tetap hidup dan mudah dipelajari oleh siapa saja.
        </p>
      </div>
    </div>
    <div class="wrap stats">
      <div class="stat"><span class="stat-icon">📖</span><div><strong><?= $dataError ? '&#8212;' : number_format($total_kosakata, 0, ',', '.') . ' Kata' ?></strong><small>Terus bertambah</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#e8a900">▦</span><div><strong><?= $dataError ? '&#8212;' : number_format($total_tema, 0, ',', '.') . ' Tema' ?></strong><small>Belajar sesuai minat</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#e8786b">♡</span><div><strong>Untuk semua</strong><small>Siswa & masyarakat</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#6a83c9">🌱</span><div><strong>Bahasa lestari</strong><small>Warisan kita bersama</small></div></div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap footer-inner">
    <a class="brand" href="index.php"><span class="brand-mark">📚</span><span>Kamus <em style="color:#ffca43">Cirebon</em><small>Leluhur, Luhung, Lestari</small></span></a>
    <nav class="footer-links"><a href="index.php">Beranda</a><a href="kategori.php">Kategori</a><a href="#tentang">Tentang</a></nav>
    <div class="copyright">© <?= date('Y') ?> Kamus Cirebon.</div>
  </div>
</footer>
<script>
  const menuToggle = document.getElementById('menuToggle');
  const navLinks = document.getElementById('navLinks');
  menuToggle.addEventListener('click', () => {
    const opened = navLinks.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', String(opened));
  });
</script>
</body>
</html>
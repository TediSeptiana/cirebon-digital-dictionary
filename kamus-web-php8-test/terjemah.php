<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Koneksi database belum tersedia.');
}

$input = trim((string)($_POST['teks'] ?? ''));
$arah = (string)($_POST['arah'] ?? 'id-to-crb');
if (!in_array($arah, ['id-to-crb', 'crb-to-id'], true)) {
    $arah = 'id-to-crb';
}
if (mb_strlen($input) > 500) {
    $input = mb_substr($input, 0, 500);
}

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$hasil = '';
$breakdown = [];
$totalKata = 0;
$kataDiterjemahkan = 0;
$errorMsg = '';

if ($input !== '') {
    try {
        // Pecah kalimat berdasarkan spasi
        $parts = preg_split('/\s+/u', $input, -1, PREG_SPLIT_NO_EMPTY);
        
        // Ekstrak kata murni (tanpa tanda baca di awal/akhir)
        $lookupMap = [];
        foreach ($parts as $i => $part) {
            if (preg_match('/^([^\p{L}\p{N}]*)([\p{L}\p{N}]+(?:[-\'’][\p{L}\p{N}]+)*)([^\p{L}\p{N}]*)$/u', $part, $m)) {
                $lookupMap[$i] = [
                    'prefix' => $m[1],
                    'word'   => $m[2],
                    'suffix' => $m[3],
                ];
            }
        }
        
        // Kumpulkan kata unik (lowercase) untuk query batch
        $uniqueWords = array_values(array_unique(array_map(
            function($v) { return mb_strtolower($v['word']); },
            $lookupMap
        )));
        
        if (count($uniqueWords) > 0) {
            $ph = [];
            $params = [];
            foreach ($uniqueWords as $i => $w) {
                $ph[] = ':w' . $i;
                $params[':w' . $i] = $w;
            }
            $inList = implode(',', $ph);
            
            $primaryCol = ($arah === 'id-to-crb') ? 'konsep_indonesia' : 'lema_cirebon';
            $targetCol  = ($arah === 'id-to-crb') ? 'lema_cirebon' : 'konsep_indonesia';
            
            $sql = "
                SELECT LOWER(TRIM(word)) AS source, $targetCol AS target, 1 AS priority
                FROM kosakata,
                     unnest(regexp_split_to_array(LOWER($primaryCol), '\s*[;,/]\s*')) AS word
                WHERE LOWER(TRIM(word)) IN ($inList)

                UNION ALL

                SELECT LOWER(TRIM(word)) AS source, $targetCol AS target, 2 AS priority
                FROM kosakata,
                     unnest(regexp_split_to_array(LOWER(headword_asal), '\s*[;,/]\s*')) AS word
                WHERE LOWER(TRIM(word)) IN ($inList)
                  AND headword_asal IS NOT NULL AND headword_asal <> ''

                ORDER BY priority ASC
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $dict = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $src = trim((string)$row['source']);
                $tgt = trim((string)$row['target']);
                if ($src !== '' && $tgt !== '') {
                    if (!isset($dict[$src])) {
                        $dict[$src] = [];
                    }
                    // Pecah jika di database ada titik koma (misal: "isun; abdi")
                    $tgtParts = preg_split('/\s*[;,]\s*/', $tgt);
                    foreach ($tgtParts as $t) {
                        if ($t !== '' && !in_array($t, $dict[$src])) {
                            $dict[$src][] = $t; // Simpan sebagai Array
                        }
                    }
                }
            }
            
            // Rekonstruksi kalimat
            $hasilParts = [];
            foreach ($parts as $i => $part) {
                $totalKata++;
                if (isset($lookupMap[$i])) {
                    $info  = $lookupMap[$i];
                    $lower = mb_strtolower($info['word']);
                    if (isset($dict[$lower]) && !empty($dict[$lower])) {
                        // Ambil maksimal 3 sinonim agar tidak terlalu panjang
                        $synonyms = array_slice($dict[$lower], 0, 3);
                        $joinedTgt = implode(' / ', $synonyms);

                        $hasilParts[] = $info['prefix'] . $joinedTgt . $info['suffix'];
                        $breakdown[] = [
                            'asal'      => $info['word'],
                            'hasil'     => $joinedTgt,
                            'ditemukan' => true,
                        ];
                        $kataDiterjemahkan++;
                    } else {
                        $hasilParts[] = $info['prefix'] . $info['word'] . $info['suffix'];
                        $breakdown[] = [
                            'asal'      => $info['word'],
                            'hasil'     => '—',
                            'ditemukan' => false,
                        ];
                    }
                } else {
                    $hasilParts[] = $part;
                }
            }
            $hasil = implode(' ', $hasilParts);
        } else {
            $hasil = $input;
        }
    } catch (Throwable $ex) {
        error_log('Translate error: ' . $ex->getMessage());
        $errorMsg = 'Terjadi kesalahan saat menerjemahkan.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Terjemah Kalimat — Kamus Cirebon</title>
<style>
:root{--green:#176b55;--dark:#124b3d;--yellow:#ffbf36;--cream:#fffaf0;--ink:#203a32;--muted:#697970;--mint:#e3f6e9;--pink:#ffe5eb;--blue:#dff3ff;--line:#e5ece5;--shadow:0 10px 26px rgba(36,72,55,.08)}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:"Trebuchet MS",Arial,sans-serif;line-height:1.55}a{color:inherit;text-decoration:none}input,button,textarea,select{font:inherit}.wrap{width:min(1100px,calc(100% - 36px));margin:auto}
.topbar{background:#fff;border-bottom:1px solid var(--line)}.nav{min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:1.15rem;line-height:1.1}.mark{width:44px;height:44px;border-radius:15px;background:var(--yellow);display:grid;place-items:center;font-size:1.5rem}.brand em{color:#e99b00;font-style:normal}.brand small{display:block;font-size:.68rem;color:var(--muted);margin-top:4px}.navlinks{display:flex;gap:8px}.navlinks a{padding:10px 14px;border-radius:999px;font-size:.9rem;font-weight:800}.navlinks a:hover,.navlinks .active{background:var(--mint);color:var(--green)}
.hero{padding:38px 0 28px;background:linear-gradient(135deg,#dff7ff,#f4ffef 55%,#fff0c9);position:relative;overflow:hidden}.hero:after{content:"🌐";position:absolute;right:8%;top:20px;font-size:4.5rem;opacity:.3}.crumb{margin-bottom:15px;color:var(--muted);font-size:.88rem;font-weight:700}.crumb a{color:var(--green)}h1{font-size:clamp(1.9rem,3.6vw,3rem);line-height:1.1;letter-spacing:-1px;margin:14px 0 12px}h1 span{color:#e99b00}.hero p{margin:0;color:#5b7066;max-width:640px}
main{padding:30px 0 60px}
.translator{background:#fff;border:1px solid var(--line);border-radius:22px;padding:24px;box-shadow:var(--shadow);margin-bottom:24px}
.direction{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.direction label{cursor:pointer;border:1px solid #d4dfd6;background:rgba(255,255,255,.8);padding:9px 14px;border-radius:999px;font-size:.88rem;font-weight:700;display:inline-flex;align-items:center;gap:6px;transition:.2s}
.direction label:hover{background:var(--mint)}
.direction label.is-active{background:var(--mint);border-color:var(--green);color:var(--green)}
.direction input{accent-color:var(--green);margin:0}
.grid-form{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
.box{background:#fbfdfb;border:2px solid var(--line);border-radius:16px;padding:16px;min-height:180px}
.box label{display:block;font-size:.75rem;text-transform:uppercase;letter-spacing:.7px;color:var(--muted);font-weight:900;margin-bottom:8px}
.box textarea{width:100%;min-height:100px;border:0;background:transparent;resize:vertical;outline:0;font-size:1.05rem;line-height:1.5;font-family:inherit;color:var(--ink)}
.box.has-result{background:#f7fff9;border-color:#bce1cb}
.result-text{font-size:1.15rem;font-weight:800;color:var(--green);line-height:1.6;word-break:break-word;margin-bottom:10px}
.result-text .unknown{color:#c0392b;background:#fff2f0;padding:1px 6px;border-radius:5px;font-weight:700}
.btn{border:0;border-radius:11px;padding:12px 20px;background:var(--green);color:white;font-weight:900;cursor:pointer;transition:opacity .2s}
.btn:hover{opacity:.9}
.btn-tts{background:var(--yellow);color:var(--dark);padding:10px 16px;font-size:.88rem}
.actions{display:flex;justify-content:space-between;gap:12px;margin-top:18px;flex-wrap:wrap}
.stats-info{background:var(--blue);border-radius:12px;padding:12px 16px;margin-top:16px;font-size:.9rem;color:#2b4d5c}
.breakdown{margin-top:24px}
.breakdown h3{margin:0 0 12px;font-size:1.05rem}
.breakdown table{width:100%;border-collapse:collapse;font-size:.92rem}
.breakdown th,.breakdown td{text-align:left;padding:10px 12px;border-bottom:1px solid #edf1ed}
.breakdown th{background:#fbfcfa;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.5px}
.breakdown tr.notfound td{color:#c0392b}
.breakdown tr.notfound td:last-child{font-style:italic;font-size:.85rem}
.breakdown td:first-child{font-weight:800;color:var(--ink)}
.breakdown td:nth-child(2){color:var(--green);font-weight:800}
.empty-state{background:#fff;border:2px dashed #d7e5d9;border-radius:20px;padding:36px 20px;text-align:center;color:var(--muted)}
.empty-state .big{font-size:3rem;margin-bottom:8px}
footer{background:var(--dark);color:#fff;padding:24px 0;margin-top:40px}footer .wrap{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}footer small{color:#d0e1d8}
@media(max-width:800px){.grid-form{grid-template-columns:1fr}.direction label{padding:8px 11px;font-size:.82rem}.hero:after{font-size:3rem}}
</style>
</head>
<body>
<header class="topbar"><div class="wrap nav">
<a class="brand" href="index.php"><span class="mark">📚</span><span>Kamus <em>Cirebon</em><small>Leluhur, Luhung, Lestari</small></span></a>
<nav class="navlinks">
  <a href="index.php">⌂ Beranda</a>
  <a href="kategori.php">▦ Kategori</a>
  <a class="active" href="terjemah.php">🌐 Terjemah</a>
</nav>
</div></header>

<section class="hero"><div class="wrap">
<div class="crumb"><a href="index.php">Beranda</a> &nbsp;›&nbsp; Terjemah Kalimat</div>
<h1>Terjemah <span>Kalimat</span> Cirebon</h1>
<p>Ketik kalimat dalam bahasa Indonesia atau Cirebon. Sistem akan menerjemahkan kata per kata menggunakan database kamus.</p>
</div></section>

<main class="wrap">
  <form class="translator" method="post">
    <div class="direction" aria-label="Arah terjemahan">
      <label class="<?= $arah === 'id-to-crb' ? 'is-active' : '' ?>"><input type="radio" name="arah" value="id-to-crb" <?= $arah === 'id-to-crb' ? 'checked' : '' ?>> 🇮🇩 Indonesia → Cirebon</label>
      <label class="<?= $arah === 'crb-to-id' ? 'is-active' : '' ?>"><input type="radio" name="arah" value="crb-to-id" <?= $arah === 'crb-to-id' ? 'checked' : '' ?>> 🔁 Cirebon → Indonesia</label>
    </div>

    <div class="grid-form">
      <div class="box">
        <label><?= $arah === 'id-to-crb' ? 'Bahasa Indonesia' : 'Bahasa Cirebon' ?></label>
        <textarea name="teks" placeholder="Contoh: <?= $arah === 'id-to-crb' ? 'Saya makan nasi setiap pagi' : 'Kula mangan sekul saben isuk' ?>" maxlength="500"><?= e($input) ?></textarea>
      </div>
      <div class="box <?= $hasil !== '' ? 'has-result' : '' ?>">
        <label>Hasil Terjemahan <?= $arah === 'id-to-crb' ? '(Cirebon)' : '(Indonesia)' ?></label>
        <?php if ($hasil !== ''): ?>
          <div class="result-text" id="hasil-teks">
            <?php
              // Tampilkan hasil; kata dengan [xxx?] di-highlight
              $escaped = e($hasil);
              $escaped = preg_replace('/\[([^\]]+)\?\]/u', '<span class="unknown">$1 ?</span>', $escaped);
              echo $escaped;
            ?>
          </div>
          <button type="button" class="btn btn-tts" onclick="speakResult()">🔊 Dengarkan</button>
        <?php else: ?>
          <p style="color:var(--muted);margin:0;font-style:italic;">Hasil terjemahan akan muncul di sini.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="actions">
      <button type="submit" class="btn">Terjemahkan →</button>
      <?php if ($input !== ''): ?>
        <a href="terjemah.php" style="color:var(--muted);font-weight:700;font-size:.9rem;align-self:center;">↺ Reset</a>
      <?php endif; ?>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="stats-info" style="background:#ffe5eb;color:#9b3348;"><?= e($errorMsg) ?></div>
    <?php elseif ($input !== '' && $hasil !== ''): ?>
      <div class="stats-info">
        📊 <strong><?= number_format($kataDiterjemahkan,0,',','.') ?></strong> dari <strong><?= number_format($totalKata,0,',','.') ?></strong> kata berhasil diterjemahkan.
        <?php if ($kataDiterjemahkan < $totalKata): ?>
          <br><small>💡 Kata bertanda merah <span style="background:#fff2f0;color:#c0392b;padding:1px 5px;border-radius:4px;font-weight:700;">kata ?</span> belum ada di database kami.</small>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </form>

  <?php if (!empty($breakdown)): ?>
    <section class="breakdown">
      <h3>🔍 Rincian Per Kata</h3>
      <table>
        <thead><tr><th>Kata Asal</th><th>Hasil Terjemahan</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($breakdown as $b): ?>
          <tr class="<?= $b['ditemukan'] ? '' : 'notfound' ?>">
            <td><?= e($b['asal']) ?></td>
            <td><?= $b['ditemukan'] ? e($b['hasil']) : '—' ?></td>
            <td><?= $b['ditemukan'] ? '✅ Ditemukan' : '❌ Tidak ada di database' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php elseif ($input === ''): ?>
    <div class="empty-state">
      <div class="big">🌐</div>
      <strong>Belum ada input.</strong>
      <p>Ketik kalimat di atas, lalu klik <b>Terjemahkan</b>.</p>
    </div>
  <?php endif; ?>
</main>

<footer><div class="wrap"><strong>📚 Kamus Cirebon</strong><small>Belajar kata, merawat budaya. © <?= date('Y') ?></small></div></footer>

<script>
function speakResult() {
    var el = document.getElementById('hasil-teks');
    if (!el) return;
    var text = el.textContent.trim();
    if (!text) return;
    if (!('speechSynthesis' in window)) {
        alert('Browser Anda tidak mendukung fitur suara.');
        return;
    }
    window.speechSynthesis.cancel();
    var utter = new SpeechSynthesisUtterance(text);
    utter.lang = 'id-ID';
    utter.rate = 0.9;
    utter.pitch = 1;
    window.speechSynthesis.speak(utter);
}

// Auto-submit form saat ganti arah
document.querySelectorAll('.direction input[type=radio]').forEach(function (r) {
    r.addEventListener('change', function () {
        var form = r.closest('form');
        var ta = form.querySelector('textarea[name=teks]');
        if (ta && ta.value.trim() !== '') form.submit();
    });
});
</script>
</body>
</html>
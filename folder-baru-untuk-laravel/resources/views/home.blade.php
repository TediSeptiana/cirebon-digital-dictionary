<x-layouts.app title="Kamus Cirebon — Ayo Jelajahi!">

  @if ($dataError)
        <div class="wrap" style="margin-top:20px">
      <div style="background:#ffe5eb;color:#9b3348;padding:14px 18px;border-radius:14px;font-weight:800">
        Sebagian data beranda tidak dapat dimuat karena masalah pada server. Silakan coba beberapa saat lagi atau hubungi administrator.
      </div>
    </div>
  @endif

  <section class="hero">
    <div class="wrap hero-grid">
      <div>
        <span class="eyebrow">✨ Ayo jelajahi bahasa daerah!</span>
        <h1>Temukan Kata dalam <span class="highlight">Bahasa Cirebon</span></h1>
        <p class="hero-copy">Belajar mengenal dan melestarikan bahasa Cirebon dengan cara yang mudah, menyenangkan, dan interaktif.</p>

        <form action="{{ route('pencarian') }}" method="get">
          <div class="search-box">
            <span aria-hidden="true" style="align-self:center;padding-left:9px;font-size:1.2rem">🔎</span>
            <input type="search" name="q" value="{{ request('q') }}"
                   placeholder="Ketik kata dalam bahasa Indonesia atau Cirebon..."
                   aria-label="Kata yang ingin dicari" required>
            <button type="submit">Cari kata →</button>
          </div>
          <div class="direction" aria-label="Arah terjemahan">
            <label><input type="radio" name="arah" value="id-to-crb" checked> 🇮🇩 Indonesia → Cirebon</label>
            <label><input type="radio" name="arah" value="crb-to-id"> 🔁 Cirebon → Indonesia</label>
          </div>
        </form>
      </div>

      <div class="hero-art" aria-label="Ilustrasi buku belajar bahasa Cirebon">
        <div class="art-cloud cloud-one"></div>
        <div class="art-cloud cloud-two"></div>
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
        <a class="section-link" href="{{ route('kategori') }}">Lihat semua kategori →</a>
      </div>
      <div class="category-grid">
        @if ($dataError)
          <p style="grid-column:1/-1;text-align:center;color:#9b3348;">Data kategori tidak dapat dimuat saat ini.</p>
        @elseif ($themes->isNotEmpty())
          @foreach ($themes as $i => $theme)
            <a class="category {{ themeColor($i) }}" href="{{ route('kategori', ['tema' => $theme->nama_tema]) }}">
              <span class="emoji">{{ themeEmoji($theme->nama_tema) }}</span>
              <strong>{{ $theme->nama_tema }}</strong>
              <small>{{ number_format((int) $theme->jumlah, 0, ',', '.') }} kata</small>
            </a>
          @endforeach
        @else
          <p style="grid-column:1/-1;text-align:center;color:var(--muted);">Belum ada data kategori di database.</p>
        @endif
      </div>
    </div>
  </section>

  <section class="words-section" id="kosakata">
    <div class="wrap">
      <div class="section-head">
        <div><div class="kicker">💛 Kosakata pilihan</div><h2>Yuk, Kenalan dengan Beberapa Kata!</h2></div>
        <a class="section-link" href="{{ route('pencarian') }}">Jelajahi kosakata →</a>
      </div>
      <div class="word-grid">
        @if ($dataError)
          <p style="grid-column:1/-1;text-align:center;color:#9b3348;">Data kosakata tidak dapat dimuat saat ini.</p>
        @elseif ($words->isNotEmpty())
          @foreach ($words as $word)
            <a class="word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">
              <span class="tag">{{ $word->nama_tema ?? 'Tanpa tema' }}</span>
              <span class="word-emoji">📖</span>
              <h3>{{ $word->lema_cirebon }}</h3>
              <p>{{ $word->makna ?: ($word->konsep_indonesia ?: 'Makna belum tersedia') }}</p>
            </a>
          @endforeach
        @else
          <p style="grid-column:1/-1;text-align:center;color:var(--muted);">Belum ada data kosakata di database.</p>
        @endif
      </div>
    </div>
  </section>

  <section id="tentang" style="padding:50px 0 38px">
    <div class="wrap" style="margin-bottom:40px;">
      <div style="background:#fff;border-radius:22px;padding:35px;box-shadow:var(--shadow);max-width:800px;margin:0 auto;text-align:center;border:1px solid #edf0e9;">
        <div class="kicker" style="margin-bottom:10px;">📖 Sekilas Tentang</div>
        <h2 style="margin-top:0;color:var(--green);margin-bottom:15px;">Apa itu Kamus Cirebon?</h2>
        <p style="color:var(--muted);font-size:1.05rem;line-height:1.7;margin-bottom:0;">
          Kamus Cirebon adalah platform digital yang didedikasikan untuk melestarikan dan memperkenalkan Bahasa Cirebon kepada generasi muda.
          Dengan semangat <em>"Leluhur, Luhung, Lestari"</em>, kami mengumpulkan kosakata, makna, dan contoh kalimat sehari-hari agar kekayaan budaya ini tetap hidup dan mudah dipelajari oleh siapa saja.
        </p>
      </div>
    </div>
    <div class="wrap stats">
      <div class="stat"><span class="stat-icon">📖</span><div><strong>{{ $dataError ? '—' : number_format($totalKosakata, 0, ',', '.') . ' Kata' }}</strong><small>Terus bertambah</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#e8a900">▦</span><div><strong>{{ $dataError ? '—' : number_format($totalTema, 0, ',', '.') . ' Tema' }}</strong><small>Belajar sesuai minat</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#e8786b">♡</span><div><strong>Untuk semua</strong><small>Siswa & masyarakat</small></div></div>
      <div class="stat"><span class="stat-icon" style="background:#6a83c9">🌱</span><div><strong>Bahasa lestari</strong><small>Warisan kita bersama</small></div></div>
    </div>
  </section>

</x-layouts.app>

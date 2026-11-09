<x-layouts.app :title="($selectedTheme !== '' ? $selectedTheme . ' — ' : '') . 'Kategori — Kamus Cirebon'"
               description="Jelajahi kosakata Bahasa Cirebon berdasarkan kategori.">

  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/kategori.css') }}">
  @endpush

  <section class="hero">
    <div class="wrap">
      <div class="crumb">
        <a href="{{ route('home') }}">Beranda</a> &nbsp;›&nbsp; Kategori
        @if ($selectedTheme !== '')
          &nbsp;›&nbsp; {{ $selectedTheme }}
        @endif
      </div>
      <span class="eyebrow">🌈 Belajar sesuai minatmu</span>

      @if ($selectedTheme !== '')
        <h1>Kategori <span>{{ $selectedTheme }}</span></h1>
        <p>Jelajahi kosakata pilihan dalam tema ini. Klik kata untuk melihat makna dan contoh kalimatnya.</p>
      @else
        <h1>Pilih kategori <span>favoritmu!</span></h1>
        <p>Jelajahi kosakata Bahasa Cirebon berdasarkan tema, dari alam sampai kehidupan sehari-hari.</p>
      @endif
    </div>
  </section>

  <main class="wrap">

    {{-- STATE 1: tampilkan grid kategori --}}
    @if ($selectedTheme === '')

      <div class="section-head">
        <div>
          <div class="kicker">✨ Temukan topik seru</div>
          <h2>Semua Kategori</h2>
        </div>
        <span class="count">{{ $themes->count() }} kategori</span>
      </div>

      @if ($themes->isEmpty())
        <div class="empty">
          <div class="big">📚</div>
          <h3>Belum ada kategori</h3>
          <p>Pastikan data tabel tema sudah terisi.</p>
        </div>
      @else
        <div class="category-grid">
          @foreach ($themes as $i => $theme)
            <a class="category-card" href="{{ route('kategori', ['tema' => $theme->nama_tema]) }}">
              <span class="emoji {{ themeColor((int) $i) }}">{{ themeEmoji($theme->nama_tema) }}</span>
              <span>
                <h3>{{ $theme->nama_tema }}</h3>
                <p>{{ number_format((int) $theme->jumlah, 0, ',', '.') }} kosakata</p>
              </span>
              <span class="arrow">→</span>
            </a>
          @endforeach
        </div>
      @endif

    {{-- STATE 2: tampilkan daftar kata per tema --}}
    @else

      <a class="backlink" href="{{ route('kategori') }}">← Kembali ke semua kategori</a>

      <div class="section-head">
        <div>
          <div class="kicker">📚 Daftar kosakata</div>
          <h2>{{ $selectedTheme }}</h2>
        </div>
        <span class="count">{{ number_format($totalWords, 0, ',', '.') }} kata</span>
      </div>

      <form class="toolbar" method="get" action="{{ route('kategori') }}">
        <input type="hidden" name="tema" value="{{ $selectedTheme }}">
        <input type="search" name="q" value="{{ $q }}"
               placeholder="Cari kata dalam kategori ini..." aria-label="Cari kata dalam kategori">
        <button type="submit">Cari kata →</button>
      </form>

      @if (! $themeExists)
        <div class="empty">
          <div class="big">🧐</div>
          <h3>Kategori belum ditemukan</h3>
          <p>Pilih kategori yang tersedia dari daftar kategori.</p>
        </div>
      @elseif ($words->isEmpty())
        <div class="empty">
          <div class="big">🌱</div>
          <h3>Belum ada kata yang cocok</h3>
          <p>Coba kata lain atau hapus pencarianmu.</p>
        </div>
      @else
        <div class="word-grid">
          @foreach ($words as $word)
            <a class="word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">
              <strong>{{ $word->lema_cirebon }}</strong>
              <span class="meaning">{{ $word->makna ?: ($word->konsep_indonesia ?: 'Makna belum tersedia') }}</span>
              <span class="more">Lihat detail →</span>
            </a>
          @endforeach
        </div>

        @if ($words->hasPages())
          <nav class="pagination">
            @if ($words->previousPageUrl())
              <a href="{{ $words->previousPageUrl() }}">← Sebelumnya</a>
            @endif
            @if ($words->nextPageUrl())
              <a href="{{ $words->nextPageUrl() }}">Berikutnya →</a>
            @endif
          </nav>
        @endif
      @endif

    @endif

  </main>

</x-layouts.app>
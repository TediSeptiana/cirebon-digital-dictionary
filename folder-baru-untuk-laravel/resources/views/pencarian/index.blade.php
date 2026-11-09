<x-layouts.app
    :title="($q !== '' ? $q . ' — ' : '') . 'Pencarian — Kamus Cirebon'"
    description="Cari kosakata Bahasa Cirebon di kamus digital.">

  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/pencarian.css') }}">
  @endpush

  <section class="hero">
    <div class="wrap">
      <div class="crumb">
        <a href="{{ route('home') }}">Beranda</a> &nbsp;›&nbsp; Pencarian
      </div>
      <span class="eyebrow">🔎 Cari kata dalam kamus</span>

      <h1>
        @if ($q !== '')
          Hasil untuk <span>"{{ $q }}"</span>
        @else
          Cari <span>kosakata</span> Cirebon
        @endif
      </h1>

      <form class="search-form" method="get" action="{{ route('pencarian') }}">
        <input type="search" name="q" value="{{ $q }}"
               placeholder="Ketik kata dalam bahasa Indonesia atau Cirebon..."
               aria-label="Kata yang ingin dicari" required autofocus>
        <button type="submit">Cari →</button>
      </form>

      <div class="direction" aria-label="Arah terjemahan">
        <label class="{{ $arah === 'id-to-crb' ? 'is-active' : '' }}">
          <input type="radio" name="arah" value="id-to-crb" {{ $arah === 'id-to-crb' ? 'checked' : '' }}>
          🇮🇩 Indonesia → Cirebon
        </label>
        <label class="{{ $arah === 'crb-to-id' ? 'is-active' : '' }}">
          <input type="radio" name="arah" value="crb-to-id" {{ $arah === 'crb-to-id' ? 'checked' : '' }}>
          🔁 Cirebon → Indonesia
        </label>
      </div>
    </div>
  </section>

  <main class="wrap">

    @if ($error !== '')
      <div class="error">{{ $error }}</div>

    @elseif ($q === '')
      <div class="hint">
        <strong>Mulai mencari kata.</strong><br>
        Ketik kata pada kolom di atas, lalu pilih arah terjemahan:
        <ul style="margin:10px 0 0;padding-left:20px">
          <li><b>Indonesia → Cirebon</b> — cari kata berdasarkan konsep/makna bahasa Indonesia.</li>
          <li><b>Cirebon → Indonesia</b> — cari kata berdasarkan lema atau headword Cirebon.</li>
        </ul>
      </div>

    @elseif ($total === 0)
      <div class="empty">
        <div class="big">🧐</div>
        <h3>Tidak ada hasil untuk "{{ $q }}"</h3>
        <p>Coba kata lain, periksa ejaan, atau ubah arah terjemahan.</p>
      </div>

    @else
      <div class="section-head">
        <div>
          <div class="kicker">✨ Hasil pencarian</div>
          <h2>{{ number_format($total, 0, ',', '.') }} kata ditemukan</h2>
        </div>
        <span class="count-pill">Halaman {{ $words->currentPage() }} / {{ $words->lastPage() }}</span>
      </div>

      <div class="word-grid">
        @foreach ($words as $word)
          <a class="word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">
            <span class="tag">{{ $word->nama_tema }}</span>

            @if ($arah === 'crb-to-id')
              <strong>{!! highlight_search($word->lema_cirebon, $q) !!}</strong>
            @else
              <strong>{{ $word->lema_cirebon }}</strong>
            @endif

            @if ($arah === 'id-to-crb')
              <span class="meaning">{!! highlight_search($word->konsep_indonesia ?? $word->makna ?? '', $q) !!}</span>
            @else
              <span class="meaning">{{ $word->makna ?? $word->konsep_indonesia ?? '' }}</span>
            @endif

            <span class="more">Lihat detail →</span>
          </a>
        @endforeach
      </div>

      @if ($words->hasPages())
        <nav class="pagination" aria-label="Navigasi halaman">
          @if ($words->onFirstPage() === false)
            <a href="{{ $words->previousPageUrl() }}">← Sebelumnya</a>
          @endif
          <span class="current">Halaman {{ $words->currentPage() }} / {{ $words->lastPage() }}</span>
          @if ($words->hasMorePages())
            <a href="{{ $words->nextPageUrl() }}">Berikutnya →</a>
          @endif
        </nav>
      @endif

    @endif

  </main>

  @push('scripts')
    <script>
      // Klik label arah → langsung submit form (UX: tidak perlu klik tombol Cari lagi)
      document.querySelectorAll('.direction input[type=radio]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          var form = document.querySelector('.search-form');
          if (form && form.querySelector('input[name=q]').value.trim() !== '') {
            form.submit();
          }
        });
      });
    </script>
  @endpush

</x-layouts.app>
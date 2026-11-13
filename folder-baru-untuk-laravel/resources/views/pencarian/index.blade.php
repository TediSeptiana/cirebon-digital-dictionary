<x-layouts.app
    :title="($q !== '' ? $q . ' — ' : '') . 'Pencarian — Kamus Cirebon'"
    description="Cari kosakata Bahasa Cirebon di kamus digital.">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pencarian.css') }}?v={{ time() }}">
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

            <!-- Form Utama Membungkus Search Box dan Radio Arah -->
            <form class="search-form-wrap" method="get" action="{{ route('pencarian') }}">
                <div class="search-box">
                    <input type="search" name="q" value="{{ $q }}"
                           placeholder="Ketik kata dalam bahasa Indonesia atau Cirebon..."
                           aria-label="Kata yang ingin dicari" required autofocus>
                    <button type="submit">Cari →</button>
                </div>

                <!-- Radio Arah (Sekarang Berada di Dalam Form) -->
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
            </form>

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
                <!-- Emoji diganti dengan badge fungsional -->
                <span class="empty-badge">0 Hasil</span>
                <h3>Tidak ada kata yang cocok untuk "{{ $q }}"</h3>
                <p>Periksa kembali ejaan kata atau coba balik arah terjemahan di atas.</p>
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
                    @php
                        // Logika Fallback jika data kosong
                        $meaningText = ($arah === 'id-to-crb')
                            ? ($word->konsep_indonesia ?: $word->makna)
                            : ($word->makna ?: $word->konsep_indonesia);
                    @endphp
                    <a class="word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">

                        <span class="tag">{{ $word->nama_tema ?: 'Tanpa tema' }}</span>

                        @if ($arah === 'crb-to-id')
                            <strong>{!! highlight_search($word->lema_cirebon, $q) !!}</strong>
                        @else
                            <strong>{{ $word->lema_cirebon }}</strong>
                        @endif

                        <span class="meaning">
              <span class="word-meaning-label">Artinya</span>
              @if ($meaningText)
                                @if ($arah === 'id-to-crb')
                                    {!! highlight_search($meaningText, $q) !!}
                                @else
                                    {{ $meaningText }}
                                @endif
                            @else
                                Makna belum tersedia
                            @endif
            </span>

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
            // Selector diperbarui ke .search-form-wrap (karena form sekarang membungkus semuanya)
            document.querySelectorAll('.direction input[type=radio]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    var form = document.querySelector('.search-form-wrap');
                    if (form && form.querySelector('input[name=q]').value.trim() !== '') {
                        form.submit();
                    }
                });
            });
        </script>
    @endpush

</x-layouts.app>

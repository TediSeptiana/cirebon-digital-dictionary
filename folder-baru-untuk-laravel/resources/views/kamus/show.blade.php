<x-layouts.app
    :title="$notFound ? 'Kata tidak ditemukan — Kamus Cirebon' : ($word->lema_cirebon . ' — Kamus Cirebon')">

    @push('styles')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Javanese&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/detail.css') }}?v={{ time() }}">
    @endpush

    @if ($notFound)

        <main class="wrap notfound">
            <span class="notfound-badge">404 · Tidak Ditemukan</span>
            <h1>Entri kamus belum tersedia</h1>
            <p>Periksa kembali kata yang dipilih atau cari kosakata lain di kamus.</p>
            <a class="btn" href="{{ route('pencarian') }}">Buka halaman pencarian →</a>
        </main>

    @else

        <section class="hero">
            <div class="wrap">
                <div class="crumb">
                    <a href="{{ route('home') }}">Beranda</a> &nbsp;›&nbsp;
                    <a href="{{ route('pencarian') }}">Pencarian</a> &nbsp;›&nbsp;
                    Detail kata
                </div>

                <article class="word-panel">
                    <div class="word-top">
                        <!-- Kiri: Lema dan Konsep -->
                        <div class="word-head-main">
                            <span class="badge">{{ $word->nama_tema ?: 'Tanpa tema' }}</span>
                            <h1>{{ $word->lema_cirebon }}</h1>

                            <!-- Sembunyikan konsep jika kosong -->
                            @if (! empty($word->konsep_indonesia))
                                <p class="concept">Padanan Indonesia: <strong>{{ $word->konsep_indonesia }}</strong></p>
                            @endif
                        </div>

                        <!-- Kanan: Aksara Carakan (Menggantikan posisi Emoji) -->
                        <div class="aksara-wrap aksara-hero" id="aksara-lema-wrap">
                            <span class="aksara-label">Aksara Carakan</span>
                            <div class="aksara-text" id="aksara-lema"
                                 data-carakan="{{ $word->lema_cirebon }}"
                                 data-latin="{{ $word->lema_cirebon }}"></div>
                        </div>
                    </div>

                    <div class="meaning">
                        <small>Makna kata</small>
                        <p>{{ $word->makna ?: ($word->konsep_indonesia ?: 'Makna belum tersedia') }}</p>
                    </div>

                    <div class="actions">
                        <!-- Perbaikan Bug URL Tautan Cari -->
                        @if (! empty($word->konsep_indonesia))
                            <a class="btn" href="{{ route('pencarian', ['q' => $word->konsep_indonesia, 'arah' => 'id-to-crb']) }}">Cari kata terkait →</a>
                        @elseif (! empty($word->nama_tema))
                            <a class="btn" href="{{ route('kategori', ['tema' => $word->nama_tema]) }}">Lihat tema {{ $word->nama_tema }} →</a>
                        @endif
                        <a class="btn alt" href="{{ route('pencarian') }}">Jelajahi kata lainnya</a>
                    </div>
                </article>
            </div>
        </section>

        <main class="wrap content">
            <h2 class="section-title">💬 Contoh dalam kalimat</h2>

            @if ($examples->isEmpty())
                <div class="empty-example">Belum ada contoh kalimat untuk kosakata ini.</div>
            @else
                <div class="examples">
                    @foreach ($examples as $ex)
                        @php
                            $contohBersih = bersihkan_placeholder($ex->contoh_cirebon, $kataPengganti);
                        @endphp
                        <article class="example">
                            <span class="label">Bahasa Cirebon</span>
                            <p class="crb">{{ $contohBersih }}</p>

                            <div class="aksara-wrap aksara-contoh">
                                <span class="aksara-label">Aksara Carakan</span>
                                <div class="aksara-text"
                                     data-carakan="{{ $contohBersih }}"
                                     data-latin="{{ $contohBersih }}"></div>
                            </div>

                            @if (! empty($ex->terjemahan_contoh))
                                <span class="label">Terjemahan Indonesia</span>
                                <p class="idn">{{ $ex->terjemahan_contoh }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            <!-- Kata Terkait -->
            @if ($related->isNotEmpty())
                <section class="related">
                    <h2 class="section-title">🌱 Kata yang mungkin berkaitan</h2>
                    <div class="related-grid">
                        @foreach ($related as $r)
                            <a class="related-card" href="{{ route('kamus.show', $r->id_kandidat) }}">
                                <strong>{{ $r->lema_cirebon }}</strong>
                                <small>{{ ($r->makna ?: $r->konsep_indonesia) ?: 'Makna belum tersedia' }}</small>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Metadata Sumber Leksikon (Dipindah ke Bawah) -->
            <section class="lexicon-meta" aria-label="Informasi sumber leksikon">
                <div class="meta-grid">
                    <div class="meta"><small>ID kosakata</small><strong>{{ $word->id_kandidat }}</strong></div>
                    <div class="meta"><small>Headword asal</small><strong>{{ $word->headword_asal ?: '—' }}</strong></div>
                    <div class="meta"><small>Skor QC</small><strong>{{ $word->qc_score !== null ? $word->qc_score : 'Belum tersedia' }}</strong></div>
                </div>
                @if (! empty($word->catatan))
                    <p class="meta-note"><strong>Catatan data:</strong> {{ $word->catatan }}</p>
                @endif
            </section>
        </main>

    @endif

    @push('scripts')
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
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                function getConverter() {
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
    @endpush

</x-layouts.app>

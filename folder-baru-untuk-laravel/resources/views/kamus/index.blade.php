<x-layouts.app
    :title="($letter !== '' ? 'Huruf ' . $letter . ' — ' : '') . 'Daftar Kosakata A–Z — Kamus Cirebon'"
    description="Jelajahi daftar kosakata Bahasa Cirebon menurut urutan alfabet.">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/kamus-index.css') }}">
    @endpush

    <section class="alphabet-hero">
        <div class="wrap">
            <div class="alphabet-crumb">
                <a href="{{ route('home') }}">Beranda</a> &nbsp;›&nbsp; Daftar kosakata
            </div>
            <span class="eyebrow">📚 Kamus Cirebon</span>
            <h1>Jelajahi kosakata <span> A–Z</span></h1>
            <p>Pilih huruf untuk menemukan kata Bahasa Cirebon dan melihat maknanya.</p>
        </div>
    </section>

    <main class="wrap alphabet-content">
        <section class="carakan-translator" aria-labelledby="carakan-translator-title">
            <div class="carakan-translator-intro">
                <span class="carakan-translator-eyebrow">Aksara Cirebon</span>
                <h2 id="carakan-translator-title">Alih aksara Cirebon ke Carakan</h2>
                <p>Tulis bahasa Cirebon dengan huruf Latin. Hasil Carakan muncul otomatis. Fitur ini mengalihaksarakan tulisan, bukan menerjemahkan maknanya.</p>
            </div>

            <div class="carakan-translator-workspace">
                <div class="carakan-translator-field">
                    <label for="carakan-latin-input">Latin Cirebon</label>
                    <textarea id="carakan-latin-input" rows="3" placeholder="Contoh: isun arep mangan" spellcheck="false"></textarea>
                </div>

                <div class="carakan-translator-field">
                    <label for="carakan-output">Aksara Carakan</label>
                    <output id="carakan-output" class="carakan-translator-output" aria-live="polite">Hasil Carakan akan tampil di sini.</output>
                </div>

                <p id="carakan-translator-status" class="carakan-translator-status" role="status" aria-live="polite">Alih aksara dilakukan di browser. Periksa kembali ejaan khusus Cirebon.</p>
            </div>
        </section>

        <nav class="alphabet-nav" aria-label="Pilih huruf alfabet">
            <a class="letter-link {{ $letter === '' ? 'active' : '' }}"
               href="{{ route('kamus.index') }}"
               @if ($letter === '') aria-current="page" @endif>Semua</a>
            @foreach ($letters as $item)
                <a class="letter-link {{ $letter === $item ? 'active' : '' }}"
                   href="{{ route('kamus.index', ['huruf' => $item]) }}"
                   @if ($letter === $item) aria-current="page" @endif>{{ $item }}</a>
            @endforeach
        </nav>

        <div class="alphabet-section-head">
            <div>
                <span class="alphabet-kicker">Daftar kosakata</span>
                <h2>{{ $letter !== '' ? 'Kata berawalan ' . $letter : 'Semua kata' }}</h2>
            </div>
            <span class="alphabet-count">{{ number_format($words->total(), 0, ',', '.') }} kata</span>
        </div>

        @if ($words->isEmpty())
            <div class="alphabet-empty">
                <span class="empty-mark">{{ $letter !== '' ? $letter : 'Aa' }}</span>
                <h3>{{ $letter !== '' ? 'Belum ada kata dengan awalan ' . $letter : 'Belum ada kosakata' }}</h3>
                <p>{{ $letter !== '' ? 'Pilih huruf lainnya untuk menjelajahi daftar kosakata.' : 'Daftar kosakata akan tampil di sini setelah tersedia.' }}</p>
            </div>
        @else
            <div class="alphabet-word-grid">
                @foreach ($words as $word)
                    <a class="alphabet-word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">
                        <span class="alphabet-word-theme">{{ $word->nama_tema }}</span>
                        <strong>{{ $word->lema_cirebon }}</strong>
                        <span class="alphabet-word-meaning">{{ $word->makna ?: ($word->konsep_indonesia ?: 'Makna belum tersedia') }}</span>
                        <span class="alphabet-word-link">Lihat detail →</span>
                    </a>
                @endforeach
            </div>

            @if ($words->hasPages())
                <nav class="alphabet-pagination" aria-label="Navigasi daftar kosakata">
                    @if ($words->previousPageUrl())
                        <a href="{{ $words->previousPageUrl() }}">← Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $words->currentPage() }} dari {{ $words->lastPage() }}</span>
                    @if ($words->nextPageUrl())
                        <a href="{{ $words->nextPageUrl() }}">Berikutnya →</a>
                    @endif
                </nav>
            @endif
        @endif
    </main>

    @push('scripts')
        <script>
            (function () {
                const input = document.getElementById('carakan-latin-input');
                const output = document.getElementById('carakan-output');
                const status = document.getElementById('carakan-translator-status');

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

                let converter = getConverter();

                function transliterate() {
                    const latin = input.value;

                    if (!latin.trim()) {
                        output.textContent = 'Hasil Carakan akan tampil di sini.';
                        status.textContent = 'Alih aksara dilakukan di browser. Periksa kembali ejaan khusus Cirebon.';
                        return;
                    }

                    if (!converter) {
                        output.textContent = '';
                        status.textContent = 'Memuat alat alih aksara…';
                        return;
                    }

                    try {
                        const result = converter(latin);
                        if (typeof result !== 'string' || result.trim() === '') {
                            output.textContent = '';
                            status.textContent = 'Teks belum dapat dialihaksarakan.';
                            return;
                        }

                        output.textContent = result;
                        status.textContent = 'Alih aksara selesai. Periksa kembali ejaan khusus Cirebon.';
                    } catch (error) {
                        console.error('Gagal mengalihaksarakan teks Cirebon.', error);
                        output.textContent = '';
                        status.textContent = 'Teks gagal dialihaksarakan. Periksa ejaan dan coba lagi.';
                    }
                }

                input.addEventListener('input', transliterate);

                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/carakanjs@1.2.1/dist/umd/index.min.js';
                script.integrity = 'sha384-D7moYzfjSp5hj6OQaNLiiXATfCf63LRfm4AJZ0WfiKRM4XLzLWvBZMXFyzpme22q';
                script.crossOrigin = 'anonymous';
                script.onload = function () {
                    converter = getConverter();
                    if (!converter) {
                        status.textContent = 'Alat alih aksara tidak tersedia. Muat ulang halaman untuk mencoba lagi.';
                        return;
                    }

                    transliterate();
                };
                script.onerror = function () {
                    status.textContent = 'Alat alih aksara gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';
                };
                document.head.appendChild(script);
            })();
        </script>
    @endpush
</x-layouts.app>

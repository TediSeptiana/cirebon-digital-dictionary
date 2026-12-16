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
</x-layouts.app>

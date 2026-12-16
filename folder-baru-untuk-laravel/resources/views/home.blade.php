<x-layouts.app title="Kamus Cirebon — Ayo Jelajahi!">

    @php
        // Alternatif: controller mengirim $featured terpisah (sudah whereNotIn → unik),
        // dan $words berisi tepat 8 kartu (4×2) tanpa duplikasi.
        //
        // Fallback defensif: bila controller lama belum mengirim $featured,
        // ambil dari $words->first() dan lewati di grid agar tidak tampil ganda.
        $hasControllerFeatured = isset($featured);

        if (!$hasControllerFeatured) {
            $featured = (!$dataError && $words->isNotEmpty()) ? $words->first() : null;

            if ($featured && $words->isNotEmpty()) {
                $words = $words->skip(1)->values();
            }
        }

        $heroHref = $featured ? route('kamus.show', $featured->id_kandidat) : null;
    @endphp

    @if ($dataError)
        <div class="wrap alert-wrap">
            <div class="alert-error">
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

            <div class="hero-art" aria-label="Contoh kata Bahasa Cirebon">
                <div class="art-cloud cloud-one"></div>
                <div class="art-cloud cloud-two"></div>

                @if ($heroHref)
                    <a class="hero-word-link" href="{{ $heroHref }}"
                       aria-label="Lihat detail kata {{ $featured->lema_cirebon }}">
                        @else
                            <div class="hero-word-link">
                                @endif
                                <div class="hero-word-card">
                                    <span class="hero-word-label">Kata Cirebon</span>
                                    <strong>{{ $featured?->lema_cirebon ?? 'Matur nuwun' }}</strong>
                                    <span class="hero-word-meaning">
              {{ ($featured?->makna ?: $featured?->konsep_indonesia) ?: 'Terima kasih' }}
            </span>
                                    <span class="hero-word-hint">
              {{ $heroHref ? 'Klik untuk lihat detail' : 'Contoh lema dari kamus' }}
            </span>
                                    <span class="hero-badge">
              {{ $heroHref ? 'Lihat detail →' : 'Kamus Cirebon' }}
            </span>
                                </div>
                            @if ($heroHref)
                    </a>
                @else
            </div>
            @endif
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
                <div class="section-links">
                    <a class="section-link" href="{{ route('kamus.index') }}">Daftar kosakata A–Z →</a>
                    <a class="section-link" href="{{ route('pencarian') }}">Jelajahi kosakata →</a>
                </div>
            </div>
            <div class="word-grid">
                @if ($dataError)
                    <p style="grid-column:1/-1;text-align:center;color:#9b3348;">Data kosakata tidak dapat dimuat saat ini.</p>
                @elseif ($words->isNotEmpty())
                    @foreach ($words as $word)
                        <a class="word-card" href="{{ route('kamus.show', $word->id_kandidat) }}">
                            <span class="tag">{{ $word->nama_tema ?? 'Tanpa tema' }}</span>
                            <h3>{{ $word->lema_cirebon }}</h3>
                            <p>
                                <span class="word-meaning-label">Artinya</span>
                                {{ $word->makna ?: ($word->konsep_indonesia ?: 'Makna belum tersedia') }}
                            </p>
                        </a>
                    @endforeach
                @else
                    <p style="grid-column:1/-1;text-align:center;color:var(--muted);">Belum ada data kosakata di database.</p>
                @endif
            </div>
        </div>
    </section>

    <section id="tentang" class="about-section">
        <div class="wrap about-editorial">
            <div class="kicker">Tentang Kamus Cirebon</div>
            <h2>Leluhur, Luhung, Lestari</h2>
            <p>
                Kamus Cirebon adalah platform digital untuk melestarikan dan memperkenalkan Bahasa Cirebon kepada generasi muda—mengumpulkan kosakata, makna, dan contoh kalimat sehari-hari agar kekayaan budaya ini tetap hidup dan mudah dipelajari.
            </p>
        </div>

        <div class="wrap stats">
            <div class="stat">
                <span class="stat-icon">Aa</span>
                <div>
                    <strong>{{ $dataError ? '—' : number_format($totalKosakata, 0, ',', '.') . ' Kata' }}</strong>
                    <small>Terus bertambah</small>
                </div>
            </div>
            <div class="stat">
                <span class="stat-icon">▦</span>
                <div>
                    <strong>{{ $dataError ? '—' : number_format($totalTema, 0, ',', '.') . ' Tema' }}</strong>
                    <small>Belajar sesuai minat</small>
                </div>
            </div>
            <div class="stat">
                <span class="stat-icon stat-icon--yellow">♡</span>
                <div><strong>Untuk semua</strong><small>Siswa & masyarakat</small></div>
            </div>
            <div class="stat">
                <span class="stat-icon stat-icon--yellow">🌱</span>
                <div><strong>Bahasa lestari</strong><small>Warisan kita bersama</small></div>
            </div>
        </div>
    </section>

</x-layouts.app>

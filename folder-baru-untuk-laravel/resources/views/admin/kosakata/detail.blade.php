<x-layouts.admin title="Detail Kosakata — Kamus Cirebon" topbarTitle="Detail Kosakata">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/kosakata-detail.css') }}">
    @endpush

    <div class="detail-heading">
        <div>
            <a class="back-link" href="{{ route('admin.kosakata') }}">← Kembali ke daftar kosakata</a>
            <span class="detail-kicker">Detail kosakata</span>
            <h1>{{ $word->lema_cirebon }}</h1>
            <p>{{ $word->konsep_indonesia }} · {{ $word->nama_tema ?: 'Tanpa tema' }}</p>
        </div>
        <span class="detail-id">{{ $word->id_kandidat }}</span>
    </div>

    @if (session('flash'))
        <div class="detail-flash">{{ session('flash') }}</div>
    @endif
    @if (session('flash_error'))
        <div class="detail-flash error">{{ session('flash_error') }}</div>
    @endif

    @if ($errors->any())
        <div class="detail-flash error">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="detail-layout">
        <section class="detail-main">
            <form method="POST" action="{{ route('admin.kosakata.detail.update') }}" class="detail-panel">
                @csrf
                <input type="hidden" name="id_kandidat" value="{{ $word->id_kandidat }}">

                <div class="detail-panel-head">
                    <div>
                        <span class="detail-kicker">Informasi utama</span>
                        <h2>Edit entri kosakata</h2>
                    </div>
                    <button type="submit" class="detail-btn">Simpan Perubahan</button>
                </div>

                <div class="detail-panel-body">
                    <div class="detail-form-grid">
                        <div class="detail-field">
                            <label for="id_tema">Tema</label>
                            <select id="id_tema" name="id_tema" required>
                                @foreach ($themes as $theme)
                                    <option value="{{ $theme->id_tema }}" {{ (string) $word->id_tema === (string) $theme->id_tema ? 'selected' : '' }}>
                                        {{ $theme->nama_tema }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="detail-field">
                            <label for="konsep_indonesia">Konsep Indonesia</label>
                            <input id="konsep_indonesia" type="text" name="konsep_indonesia" value="{{ old('konsep_indonesia', $word->konsep_indonesia) }}" required>
                        </div>
                        <div class="detail-field">
                            <label for="lema_cirebon">Lema Cirebon</label>
                            <input id="lema_cirebon" type="text" name="lema_cirebon" value="{{ old('lema_cirebon', $word->lema_cirebon) }}" required>
                        </div>
                        <div class="detail-field">
                            <label for="kelas_kata">Kelas Kata</label>
                            <input id="kelas_kata" type="text" name="kelas_kata" maxlength="50" value="{{ old('kelas_kata', $word->kelas_kata) }}" required>
                        </div>
                        <div class="detail-field">
                            <label for="tingkat_tutur">Tingkat Tutur</label>
                            <select id="tingkat_tutur" name="tingkat_tutur">
                                <option value="">Tidak ditentukan</option>
                                @foreach ($speechLevels as $value => $label)
                                    <option value="{{ $value }}" {{ old('tingkat_tutur', $word->tingkat_tutur) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="detail-field">
                            <label for="headword_asal">Headword Asal</label>
                            <input id="headword_asal" type="text" name="headword_asal" value="{{ old('headword_asal', $word->headword_asal) }}">
                        </div>
                        <div class="detail-field full">
                            <label for="makna">Makna</label>
                            <textarea id="makna" name="makna" rows="4">{{ old('makna', $word->makna) }}</textarea>
                        </div>
                        <div class="detail-field">
                            <label for="relation">Relasi</label>
                            <input id="relation" type="text" name="relation" value="{{ old('relation', $word->relation) }}">
                        </div>
                        <div class="detail-field full">
                            <label for="catatan">Catatan</label>
                            <textarea id="catatan" name="catatan" rows="3">{{ old('catatan', $word->catatan) }}</textarea>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <aside class="detail-side">
            <section class="detail-panel">
                <div class="detail-panel-head compact">
                    <div>
                        <span class="detail-kicker">Ringkasan</span>
                        <h2>Informasi entri</h2>
                    </div>
                </div>
                <div class="detail-summary">
                    <div><span>ID Kandidat</span><strong>{{ $word->id_kandidat }}</strong></div>
                    <div><span>Tema</span><strong>{{ $word->nama_tema ?: 'Tanpa tema' }}</strong></div>
                    <div><span>Jumlah contoh</span><strong>{{ $examples->count() }}</strong></div>
                </div>
            </section>

            <section class="detail-panel">
                <div class="detail-panel-head compact">
                    <div>
                        <span class="detail-kicker">Media</span>
                        <h2>Audio pengucapan</h2>
                    </div>
                </div>
                @if ($word->audio_url)
                    <div class="detail-audio-preview">
                        <audio controls preload="none" aria-label="Pratinjau audio pengucapan">
                            <source src="{{ $word->audio_url }}">
                            Browser Anda tidak mendukung pemutar audio.
                        </audio>
                    </div>
                @endif
                <form class="detail-audio-form" method="POST" action="{{ route('admin.kosakata.audio.store', $word->id_kandidat) }}" enctype="multipart/form-data">
                    @csrf
                    <div>
                        <label for="audio">Pilih file audio</label>
                        <input id="audio" type="file" name="audio" accept=".mp3,.wav,.ogg,.m4a,.webm,audio/*" required>
                        <small>MP3, WAV, OGG, M4A, atau WEBM · Maksimal 10 MB</small>
                    </div>
                    <button class="detail-btn" type="submit">{{ $word->audio_path ? 'Ganti Audio' : 'Tambah Audio' }}</button>
                </form>
            </section>

            <a class="detail-example-link" href="{{ route('admin.contoh', $word->id_kandidat) }}">
                <span>Kelola {{ $examples->count() }} contoh kalimat</span>
                <strong>→</strong>
            </a>
        </aside>
    </div>

    @if ($examples->isNotEmpty())
        <section class="detail-panel detail-examples">
            <div class="detail-panel-head compact">
                <div>
                    <span class="detail-kicker">Contoh</span>
                    <h2>Penggunaan dalam kalimat</h2>
                </div>
                <a class="detail-btn secondary" href="{{ route('admin.contoh', $word->id_kandidat) }}">Kelola Contoh</a>
            </div>
            <div class="detail-example-list">
                @foreach ($examples as $example)
                    <article>
                        <strong>{{ $example->contoh_cirebon ?: '—' }}</strong>
                        <p>{{ $example->terjemahan_contoh ?: 'Belum ada terjemahan' }}</p>
                        @if (! empty($example->status_contoh))
                            <span>{{ $example->status_contoh }}</span>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

</x-layouts.admin>

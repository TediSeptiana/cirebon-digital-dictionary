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
                        <div class="detail-field">
                            <label for="qc_status_detail">Status QC</label>
                            <input id="qc_status_detail" type="text" name="qc_status_detail" value="{{ old('qc_status_detail', $word->qc_status_detail) }}" placeholder="misal: valid / revisi">
                        </div>
                        <div class="detail-field">
                            <label for="qc_score">Skor QC</label>
                            <input id="qc_score" type="number" name="qc_score" value="{{ old('qc_score', $word->qc_score) }}" min="0" max="100" step="0.01">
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
                    <div><span>Status QC</span><strong>{{ $word->qc_status_detail ?: 'Belum ada status' }}</strong></div>
                </div>
            </section>

            <section class="detail-panel">
                <div class="detail-panel-head compact">
                    <div>
                        <span class="detail-kicker">Media</span>
                        <h2>Audio & fitur tambahan</h2>
                    </div>
                    <span class="detail-coming">Segera</span>
                </div>
                <div class="detail-empty-media">
                    <span class="media-icon">🔊</span>
                    <p>Area media disiapkan untuk audio pengucapan dan fitur pelengkap lainnya.</p>
                    <button type="button" class="detail-btn muted" disabled>Belum tersedia</button>
                </div>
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

<x-layouts.admin title="Kelola Kosakata — Kamus Cirebon" topbarTitle="Kelola Kosakata">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/kosakata.css') }}">
    @endpush

    <section class="heading">
        <h1>Kelola kosakata 📖</h1>
        <p>Tambah, edit, atau hapus data kamus secara langsung.</p>
    </section>

    @if (session('flash'))
        <div class="flash">{{ session('flash') }}</div>
    @endif
    @if (session('flash_error'))
        <div class="flash error">{{ session('flash_error') }}</div>
    @endif

    <!-- FORM TAMBAH KOSAKATA -->
    <section class="panel">
        <div class="panel-head"><h2>➕ Tambah Kosakata Baru</h2></div>
        <div style="padding: 20px;">
            <form method="POST" action="{{ route('admin.kosakata.store') }}" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items: end;">
                @csrf
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">ID Kandidat</label>
                    <input type="text" name="id_kandidat" required placeholder="Contoh: K001" value="{{ old('id_kandidat') }}" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Tema</label>
                    <select name="id_tema" required style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                        <option value="">-- Pilih Tema --</option>
                        @foreach ($themes as $t)
                            <option value="{{ $t->id_tema }}" {{ old('id_tema') == $t->id_tema ? 'selected' : '' }}>{{ $t->nama_tema }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Konsep Indonesia</label>
                    <input type="text" name="konsep_indonesia" required placeholder="Contoh: Makan" value="{{ old('konsep_indonesia') }}" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Lema Cirebon</label>
                    <input type="text" name="lema_cirebon" required placeholder="Contoh: Mangan" value="{{ old('lema_cirebon') }}" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Kelas Kata</label>
                    <input type="text" name="kelas_kata" required maxlength="50" placeholder="Contoh: Verba" value="{{ old('kelas_kata') }}" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Tingkat Tutur (Opsional)</label>
                    <select name="tingkat_tutur" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                        <option value="">-- Tidak ditentukan --</option>
                        @foreach ($speechLevels as $value => $label)
                            <option value="{{ $value }}" {{ old('tingkat_tutur') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;font-weight:800;margin-bottom:4px;">Makna (Opsional)</label>
                    <input type="text" name="makna" placeholder="Contoh: Menyuap makanan" value="{{ old('makna') }}" style="width:100%;border:1px solid #d8e4da;border-radius:8px;padding:9px;font:inherit;font-size:.85rem;">
                </div>
                <div>
                    <button class="btn" type="submit" style="width:100%;">Tambah Data</button>
                </div>
            </form>
        </div>
    </section>

    <!-- TOOLBAR PENCARIAN -->
    <form class="toolbar" method="GET" action="{{ route('admin.kosakata') }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari ID, lema, konsep, atau makna...">
        <button class="btn" type="submit">Cari →</button>
        @if ($q !== '')
            <a class="btn secondary" href="{{ route('admin.kosakata') }}">Reset</a>
        @endif
    </form>

    <!-- TABEL KOSAKATA -->
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar kosakata</h2>
            <span class="pill">{{ number_format($words->total(), 0, ',', '.') }} data</span>
        </div>

        @if ($words->isEmpty())
            <div class="empty">Tidak ada kosakata yang cocok dengan pencarian.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>ID</th><th>Tema</th><th>Konsep Indonesia</th><th>Lema Cirebon</th><th>Kelas Kata</th><th>Tingkat Tutur</th><th>Makna</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($words as $word)
                        <tr>
                            <td><strong>{{ $word->id_kandidat }}</strong></td>
                            <td>{{ $word->nama_tema }}</td>
                            <td>{{ $word->konsep_indonesia }}</td>
                            <td><strong>{{ $word->lema_cirebon }}</strong></td>
                            <td>{{ $word->kelas_kata }}</td>
                            <td>{{ $word->tingkat_tutur }}</td>
                            <td>{{ $word->makna }}</td>
                            <td>
                                <!-- Form Edit & Hapus Inline -->
                                <form class="edit-form" method="POST" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="id_kandidat" value="{{ $word->id_kandidat }}">

                                    <input name="konsep_indonesia" aria-label="Konsep Indonesia" value="{{ $word->konsep_indonesia }}" required>
                                    <input name="lema_cirebon" aria-label="Lema Cirebon" value="{{ $word->lema_cirebon }}" required>
                                    <input name="kelas_kata" aria-label="Kelas kata" value="{{ $word->kelas_kata }}" placeholder="Kelas kata" maxlength="50" required>
                                    <select name="tingkat_tutur" aria-label="Tingkat tutur">
                                        <option value="">Tidak ditentukan</option>
                                        @foreach ($speechLevels as $value => $label)
                                            <option value="{{ $value }}" {{ $word->tingkat_tutur === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input name="makna" aria-label="Makna" value="{{ $word->makna }}" placeholder="Makna">

                                    <div class="action-btns" style="flex-wrap: wrap;">
                                        <button class="btn" type="submit" formaction="{{ route('admin.kosakata.update') }}">Simpan</button>
                                        <button class="btn btn-danger" type="submit" formaction="{{ route('admin.kosakata.destroy') }}" onclick="return confirm('Yakin ingin menghapus kosakata ini? Data contoh terkait juga akan terhapus.');">Hapus</button>
                                        <a href="{{ route('admin.kosakata.detail', $word->id_kandidat) }}" class="btn" style="background:#176b55; text-decoration:none; text-align:center; padding:11px 15px;">🔎 Detail</a>
                                        <a href="{{ route('admin.contoh', $word->id_kandidat) }}" class="btn" style="background:#6a83c9; text-decoration:none; text-align:center; padding:11px 15px;">💬 Contoh</a>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($words->hasPages())
                <nav class="pagination">
                    @if ($words->previousPageUrl())
                        <a href="{{ $words->previousPageUrl() }}">← Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $words->currentPage() }} / {{ $words->lastPage() }}</span>
                    @if ($words->nextPageUrl())
                        <a href="{{ $words->nextPageUrl() }}">Berikutnya →</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>

</x-layouts.admin>

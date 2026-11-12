<x-layouts.admin title="Kelola Tema — Kamus Cirebon" topbarTitle="Kelola Tema">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/tema.css') }}">
    @endpush

    <section class="heading">
        <h1>Kelola Tema 🗂️</h1>
        <p>Atur kategori atau tema untuk pengelompokan kosakata.</p>
    </section>

    @if (session('flash_success'))
        <div class="flash">{{ session('flash_success') }}</div>
    @endif
    @if (session('flash_error'))
        <div class="flash error">{{ session('flash_error') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash error">{{ $errors->first() }}</div>
    @endif

    <!-- FORM TAMBAH TEMA -->
    <section class="panel">
        <div class="panel-head"><h2>➕ Tambah Tema Baru</h2></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.tema.store') }}" class="form-inline">
                @csrf
                <input type="text" name="nama_tema" required placeholder="Nama tema baru (misal: Pertanian)" value="{{ old('nama_tema') }}">
                <button class="btn" type="submit">Tambah</button>
            </form>
        </div>
    </section>

    <!-- TABEL DAFTAR TEMA -->
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar Tema</h2>
            <span class="badge">{{ $themes->count() }} Tema</span>
        </div>
        <div class="table-wrap" style="overflow-x:auto;">
            <table>
                <thead>
                <tr><th>ID</th><th>Nama Tema</th><th>Jumlah Kosakata</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($themes as $t)
                    <tr>
                        <td><strong>{{ $t->id_tema }}</strong></td>
                        <td>
                            <!-- Form Edit Inline -->
                            <form method="POST" action="{{ route('admin.tema.update') }}">
                                @csrf
                                <input type="hidden" name="id_tema" value="{{ $t->id_tema }}">
                                <input type="text" name="nama_tema" value="{{ $t->nama_tema }}" required>
                                <button class="btn" type="submit" style="padding:8px 12px;">Simpan</button>
                            </form>
                        </td>
                        <td>{{ number_format((int)$t->jumlah_kata, 0, ',', '.') }} kata</td>
                        <td>
                            <!-- Form Hapus -->
                            <form method="POST" action="{{ route('admin.tema.destroy') }}" onsubmit="return confirm('Hapus tema ini? Pastikan tidak ada kosakata yang memakainya.');">
                                @csrf
                                <input type="hidden" name="id_tema" value="{{ $t->id_tema }}">
                                <button class="btn btn-danger" type="submit" style="padding:8px 12px;">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;">Belum ada data tema.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

</x-layouts.admin>

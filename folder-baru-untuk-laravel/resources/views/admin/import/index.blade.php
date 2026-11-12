<x-layouts.admin title="Import CSV — Kamus Cirebon" topbarTitle="Import CSV">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/import.css') }}">
    @endpush

    <section class="heading">
        <h1>Masukkan data kamus 📥</h1>
        <p>Unggah CSV untuk memasukkan banyak baris sekaligus.</p>
    </section>

    @if (session('flash_success'))
        <div class="flash success">{{ session('flash_success') }}</div>
    @endif
    @if (session('flash_error'))
        <div class="flash error">{{ session('flash_error') }}</div>
    @endif

    <div class="stat-wrap">
        <div>
            <small>Jumlah baris di staging_csv</small>
            <strong>{{ number_format($count, 0, ',', '.') }} baris</strong>
        </div>

        @if ($count > 0)
            <form method="POST" action="{{ route('admin.import.clear') }}" onsubmit="return confirm('Yakin ingin menghapus semua data di staging? Data yang sudah di staging tidak akan bisa dikembalikan.');">
                @csrf
                <button class="btn btn-danger" type="submit">🗑️ Bersihkan Staging</button>
            </form>
        @endif
    </div>

    <!-- PANEL 1: UPLOAD CSV -->
    <section class="panel">
        <h2>1. Unggah file CSV ke Staging</h2>
        <p class="muted">Maksimal 10 MB. CSV harus memiliki header dengan delimiter koma.</p>
        <form method="POST" action="{{ route('admin.import.upload') }}" enctype="multipart/form-data">
            @csrf
            <div class="drop">
                <label for="csv_file">Pilih file CSV</label>
                <input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required>
                <p class="muted" style="margin-top:9px">Contoh nama file: kamus_publish_final.csv</p>
            </div>
            <button class="btn" type="submit">Mulai Upload →</button>
        </form>
    </section>

    <!-- PANEL 2: PROMOSI KE TABEL UTAMA -->
    <section class="panel" style="border-color: {{ $count > 0 ? '#9ccab0' : 'var(--line)' }}; {{ $count > 0 ? 'background:#f7fff8;' : '' }}">
        <h2>2. Proses ke Tabel Utama</h2>
        <p class="muted">Pindahkan data dari <code>staging_csv</code> ke tabel <code>kosakata</code>, <code>tema</code>, <code>contoh</code>, dan <code>validasi</code>. Tabel staging akan dikosongkan setelah berhasil.</p>

        <form method="POST" action="{{ route('admin.import.promote') }}" onsubmit="return confirm('Yakin ingin memproses data ini ke tabel utama? Pastikan CSV sudah benar.');">
            @csrf
            <button class="btn" type="submit" {{ $count === 0 ? 'disabled' : '' }} style="{{ $count === 0 ? 'opacity:0.5;cursor:not-allowed;background:#a0a0a0;' : '' }}">🚀 Proses ke Tabel Utama →</button>
        </form>
    </section>

</x-layouts.admin>

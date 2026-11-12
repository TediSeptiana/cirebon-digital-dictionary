<x-layouts.admin title="Kelola Contoh Kalimat — Kamus Cirebon" topbarTitle="Kelola Contoh Kalimat">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/contoh.css') }}">
    @endpush

    <section class="heading">
        <h1>Contoh Kalimat 💬</h1>
        <p>Untuk kata: <b>{{ $kata->lema_cirebon }}</b> ({{ $kata->konsep_indonesia }})</p>
    </section>

    <a href="{{ route('admin.kosakata') }}" class="btn btn-secondary" style="margin-bottom:15px; display:inline-block;">← Kembali ke Kosakata</a>

    @if (session('flash_success'))
        <div class="flash">{{ session('flash_success') }}</div>
    @endif
    @if (session('flash_error'))
        <div class="flash" style="background:#ffe5eb;color:#9b3348;">{{ session('flash_error') }}</div>
    @endif

    <!-- FORM TAMBAH CONTOH -->
    <section class="panel">
        <div class="panel-head"><h2>➕ Tambah Contoh Kalimat Baru</h2></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.contoh.store') }}">
                @csrf
                <input type="hidden" name="id_kandidat" value="{{ $kata->id_kandidat }}">

                <div class="form-group">
                    <label>Contoh dalam Bahasa Cirebon</label>
                    <input type="text" name="contoh_cirebon" required placeholder="Gunakan -- atau == sebagai pengganti kata..." class="form-control" value="{{ old('contoh_cirebon') }}">
                    <small style="color:var(--muted); display:block; margin-top:5px;">Tip: Gunakan <code>--</code> jika Anda ingin sistem otomatis menyisipkan lema kata di tengah kalimat.</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Terjemahan Bahasa Indonesia</label>
                        <input type="text" name="terjemahan_contoh" class="form-control" value="{{ old('terjemahan_contoh') }}">
                    </div>
                    <div class="form-group">
                        <label>Status Contoh (Opsional)</label>
                        <input type="text" name="status_contoh" placeholder="misal: valid / revisi" class="form-control" value="{{ old('status_contoh') }}">
                    </div>
                </div>

                <button type="submit" class="btn">Tambah Contoh →</button>
            </form>
        </div>
    </section>

    <!-- DAFTAR CONTOH -->
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar Contoh Kalimat</h2>
            <span style="font-size:.85rem;font-weight:800;color:var(--muted);">{{ $contohs->count() }} data</span>
        </div>

        @if ($contohs->isEmpty())
            <div class="empty">Belum ada contoh kalimat untuk kata ini.</div>
        @else
            @foreach ($contohs as $c)
                <div class="list-item">
                    <form method="POST" style="display:grid; grid-template-columns: 1fr 1fr auto; gap:15px; align-items:end;">
                        @csrf
                        <input type="hidden" name="id_kandidat" value="{{ $kata->id_kandidat }}">
                        <input type="hidden" name="id_contoh" value="{{ $c->id_contoh }}">

                        <div class="form-group" style="margin:0;">
                            <label>Contoh Cirebon</label>
                            <input type="text" name="contoh_cirebon" value="{{ $c->contoh_cirebon }}" required class="form-control" style="font-weight:800;">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Terjemahan Indonesia</label>
                            <input type="text" name="terjemahan_contoh" value="{{ $c->terjemahan_contoh }}" class="form-control">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Status</label>
                            <input type="text" name="status_contoh" value="{{ $c->status_contoh }}" class="form-control" style="width:100px;">
                        </div>

                        <div style="display:flex; gap:8px; margin-top:10px;">
                            <button type="submit" formaction="{{ route('admin.contoh.update') }}" class="btn">Simpan Edit</button>
                            <button type="submit" formaction="{{ route('admin.contoh.destroy') }}" onclick="return confirm('Hapus contoh kalimat ini?');" class="btn btn-danger">Hapus</button>
                        </div>
                    </form>
                </div>
            @endforeach
        @endif
    </section>

</x-layouts.admin>

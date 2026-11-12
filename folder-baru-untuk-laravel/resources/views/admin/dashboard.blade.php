<x-layouts.admin title="Dashboard Admin — Kamus Cirebon" topbarTitle="Dashboard">

    <section class="welcome">
        <div>
            <h1>Halo, {{ Auth::guard('admin')->user()->username }}! 👋</h1>
            <p>Ringkasan data Kamus Cirebon ada di sini.</p>
        </div>
        <div class="emoji">🎉</div>
    </section>

    @if ($pendingValidationCount > 0)
        <div class="alert">
            <div class="alert-text">
                <span class="alert-icon">⚠️</span>
                <div>
                    <strong>Ada {{ number_format($pendingValidationCount, 0, ',', '.') }} kata yang belum divalidasi!</strong>
                    <p>Silakan periksa data tersebut agar bisa segera digunakan oleh pengunjung website.</p>
                </div>
            </div>
            <a href="#" class="action primary" style="padding:10px 16px; white-space:nowrap;">Periksa Sekarang →</a>
        </div>
    @endif

    <section class="stats">
        <div class="stat"><div class="stat-top"><span>Total Kosakata</span><span class="stat-icon">📖</span></div><strong>{{ number_format($wordCount, 0, ',', '.') }}</strong><small>Data kosakata tersimpan</small></div>
        <div class="stat"><div class="stat-top"><span>Total Tema</span><span class="stat-icon">🗂️</span></div><strong>{{ number_format($themeCount, 0, ',', '.') }}</strong><small>Kategori kamus</small></div>
        <div class="stat"><div class="stat-top"><span>Contoh Kalimat</span><span class="stat-icon">💬</span></div><strong>{{ number_format($exampleCount, 0, ',', '.') }}</strong><small>Contoh penggunaan</small></div>
        <div class="stat"><div class="stat-top"><span>Data Validasi</span><span class="stat-icon">✅</span></div><strong>{{ number_format($validationCount, 0, ',', '.') }}</strong><small>Baris validasi tersimpan</small></div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div><h2>{{ $tableTitle }}</h2><small>Menampilkan maksimal 5 data teratas</small></div>
            <span class="pill {{ $pendingValidationCount > 0 ? 'warning' : '' }}">Aksi Cepat</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Lema Cirebon</th><th>Konsep Indonesia</th><th>Status / Tema</th></tr>
                </thead>
                <tbody>
                    @forelse ($tableData as $row)
                        <tr>
                            <td>{{ $row->id_kandidat }}</td>
                            <td><strong>{{ $row->lema_cirebon }}</strong></td>
                            <td>{{ $row->konsep_indonesia }}</td>
                            <td>{{ $row->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center;">Belum ada data kosakata.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="actions">
        <a class="action primary" href="#">📖 Kelola kosakata →</a>
        <a class="action" href="#">✓ Periksa validasi</a>
        <a class="action" href="#">⇧ Import CSV</a>
    </div>

</x-layouts.admin>
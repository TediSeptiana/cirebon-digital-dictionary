<x-layouts.admin title="Validasi Bahasa — Kamus Cirebon" topbarTitle="Validasi Bahasa">

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/validasi.css') }}">
    @endpush

    <section class="heading">
        <h1>Periksa kosakata ✨</h1>
        <p>Tinjau status validasi bahasa dan perbarui statusnya langsung dari panel admin.</p>
    </section>

    @if (session('flash_success'))
        <div class="flash">{{ session('flash_success') }}</div>
    @endif

    <div class="stats">
        <div class="stat">
            <small>Total data validasi</small>
            <strong>{{ number_format($rows->total(), 0, ',', '.') }}</strong>
        </div>
        <div class="stat">
            <small>Belum divalidasi (semua data)</small>
            <strong>{{ number_format($totalPending, 0, ',', '.') }}</strong>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar validasi</h2>
            <small>Halaman {{ $rows->currentPage() }} dari {{ $rows->lastPage() }}</small>
        </div>

        <form class="toolbar" method="GET" action="{{ route('admin.validasi') }}">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari ID, lema Cirebon, atau konsep Indonesia">
            <select name="status">
                <option value="">Semua status</option>
                <option value="belum_divalidasi" {{ $statusFilter === 'belum_divalidasi' ? 'selected' : '' }}>Belum divalidasi</option>
                <option value="valid" {{ $statusFilter === 'valid' ? 'selected' : '' }}>Valid</option>
                <option value="perlu_perbaikan" {{ $statusFilter === 'perlu_perbaikan' ? 'selected' : '' }}>Perlu Perbaikan</option>
                <option value="ditolak" {{ $statusFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <button class="btn" type="submit">Filter</button>
        </form>

        @if ($rows->isEmpty())
            <div class="empty">Tidak ada data yang cocok dengan filter.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>ID</th><th>Kosakata</th><th>Makna</th><th>Status bahasa</th><th>Status contoh</th><th>Catatan / QC</th><th>Ubah status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($rows as $row)
                        @php
                            $st = $row->status_validasi_bahasa;
                            $badgeClass = $st === 'valid' ? 'good' : ($st === 'ditolak' ? 'bad' : '');
                            $statusLabel = match($st) {
                                'belum_divalidasi' => 'Belum divalidasi',
                                'valid' => 'Valid',
                                'perlu_perbaikan' => 'Perlu perbaikan',
                                'ditolak' => 'Ditolak',
                                default => $st ?: 'Belum diisi'
                            };
                        @endphp
                        <tr>
                            <td>{{ $row->id_kandidat }}</td>
                            <td><strong>{{ $row->lema_cirebon ?? '—' }}</strong><small>{{ $row->konsep_indonesia }}</small></td>
                            <td>{{ $row->makna ?? '—' }}</td>
                            <td><span class="status {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                            <td>{{ $row->status_contoh }}</td>
                            <td>
                                {{ $row->catatan ?? '—' }}
                                @if ($row->qc_score !== null)
                                    <br><small>QC: {{ $row->qc_score }} · {{ $row->qc_status_detail }}</small>
                                @endif
                            </td>
                            <td>
                                <form class="inline-form" method="POST" action="{{ route('admin.validasi.update') }}">
                                    @csrf
                                    <input type="hidden" name="id_kandidat" value="{{ $row->id_kandidat }}">
                                    <select name="status_validasi_bahasa" aria-label="Status validasi">
                                        <option value="belum_divalidasi" {{ $st === 'belum_divalidasi' ? 'selected' : '' }}>Belum divalidasi</option>
                                        <option value="valid" {{ $st === 'valid' ? 'selected' : '' }}>Valid</option>
                                        <option value="perlu_perbaikan" {{ $st === 'perlu_perbaikan' ? 'selected' : '' }}>Perlu perbaikan</option>
                                        <option value="ditolak" {{ $st === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                    </select>
                                    <button type="submit">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <nav class="pagination">
                    @if ($rows->previousPageUrl())
                        <a href="{{ $rows->previousPageUrl() }}">← Sebelumnya</a>
                    @endif
                    @if ($rows->nextPageUrl())
                        <a href="{{ $rows->nextPageUrl() }}">Berikutnya →</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>

</x-layouts.admin>

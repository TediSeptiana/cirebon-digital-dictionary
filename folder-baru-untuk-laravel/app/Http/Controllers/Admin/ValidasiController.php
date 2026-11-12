<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidasiController extends Controller
{
    private const ALLOWED_STATUSES = ['belum_divalidasi', 'valid', 'perlu_perbaikan', 'ditolak'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $totalPending = DB::table('validasi')->where('status_validasi_bahasa', 'belum_divalidasi')->count();

        // Subquery untuk mengambil 1 status_contoh teratas
        $contohSub = DB::table('contoh')
            ->select('id_kandidat', 'status_contoh')
            ->orderBy('id_contoh')
            ->distinct('id_kandidat');

        $query = DB::table('validasi as v')
            ->leftJoin('kosakata as k', 'k.id_kandidat', '=', 'v.id_kandidat')
            ->select(
                'v.id_kandidat',
                'v.status_validasi_bahasa',
                DB::raw("COALESCE((SELECT c.status_contoh FROM contoh c WHERE c.id_kandidat = v.id_kandidat ORDER BY c.id_contoh LIMIT 1), '—') AS status_contoh"),
                'k.lema_cirebon',
                'k.konsep_indonesia',
                'k.makna',
                'k.catatan',
                'k.qc_score',
                'k.qc_status_detail'
            );

        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('k.id_kandidat', 'ILIKE', $like)
                    ->orWhere('k.lema_cirebon', 'ILIKE', $like)
                    ->orWhere('k.konsep_indonesia', 'ILIKE', $like);
            });
        }

        if ($statusFilter !== '' && in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('v.status_validasi_bahasa', $statusFilter);
        }

        $rows = $query->orderByRaw("CASE WHEN v.status_validasi_bahasa = 'belum_divalidasi' THEN 0 ELSE 1 END")
            ->orderBy('v.id_kandidat')
            ->paginate(15)
            ->withQueryString();

        return view('admin.validasi.index', compact('rows', 'q', 'statusFilter', 'totalPending'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'id_kandidat' => 'required|string',
            'status_validasi_bahasa' => 'required|in:' . implode(',', self::ALLOWED_STATUSES)
        ]);

        $updated = DB::table('validasi')
            ->where('id_kandidat', $request->id_kandidat)
            ->update(['status_validasi_bahasa' => $request->status_validasi_bahasa]);

        $msg = $updated > 0 ? 'Status validasi berhasil diperbarui.' : 'Tidak ada perubahan status.';
        return redirect()->back()->with('flash_success', $msg);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Throwable;

class HomeController extends Controller
{
    public function index()
    {
        $dataError     = false;
        $themes        = collect();
        $words         = collect();
        $featured      = null;
        $totalKosakata = 0;
        $totalTema     = 0;

        try {
            // 1) Enam tema teratas (tetap seperti versi Anda)
            $themes = DB::table('tema as t')
                ->leftJoin('kosakata as k', 'k.id_tema', '=', 't.id_tema')
                ->select('t.nama_tema', DB::raw('COUNT(k.id_kandidat) as jumlah'))
                ->groupBy('t.id_tema', 't.nama_tema')
                ->orderByDesc('jumlah')
                ->orderBy('t.nama_tema')
                ->limit(6)
                ->get();

            // 2) Grid kosakata: tepat 8 kartu → 4×2 penuh
            $words = DB::table('kosakata as k')
                ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
                ->select(
                    'k.id_kandidat',
                    'k.lema_cirebon',
                    'k.konsep_indonesia',
                    'k.makna',
                    't.nama_tema'
                )
                ->inRandomOrder()
                ->limit(8)
                ->get();

            // 3) Hero: kata di luar grid agar tidak dobel.
            //    whereNotIn aman ketika $words kosong (di-skip via when()).
            $featured = DB::table('kosakata as k')
                ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
                ->select(
                    'k.id_kandidat',
                    'k.lema_cirebon',
                    'k.konsep_indonesia',
                    'k.makna',
                    't.nama_tema'
                )
                ->when(
                    $words->isNotEmpty(),
                    fn ($q) => $q->whereNotIn('k.id_kandidat', $words->pluck('id_kandidat'))
                )
                ->inRandomOrder()
                ->first();

            // 4) Fallback: DB ≤ 8 kata → hero memakai kata pertama grid.
            //    Konsekuensi: 1 kata muncul dobel (hero + grid[0]).
            //    Dapat diterima sebagai keadaan abnormal; jangan pangkas grid.
            $featured = $featured ?? $words->first();

            // 5) Statistik
            $totalKosakata = DB::table('kosakata')->count();
            $totalTema     = DB::table('tema')->count();
        } catch (Throwable $e) {
            report($e);
            $dataError = true;
            $featured  = null;
            $words     = collect();
            $themes    = collect();
        }

        return view('home', compact(
            'dataError',
            'themes',
            'words',
            'featured',
            'totalKosakata',
            'totalTema'
        ));
    }
}

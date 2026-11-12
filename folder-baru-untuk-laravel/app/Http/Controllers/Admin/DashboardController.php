<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $wordCount = DB::table('kosakata')->count();
        $themeCount = DB::table('tema')->count();
        $exampleCount = DB::table('contoh')->count();
        $validationCount = DB::table('validasi')->count();
        
        $pendingValidationCount = DB::table('validasi')
            ->where('status_validasi_bahasa', 'belum_divalidasi')
            ->count();

        if ($pendingValidationCount > 0) {
            $tableTitle = "Butuh Validasi Segera";
            $tableData = DB::table('validasi as v')
                ->join('kosakata as k', 'k.id_kandidat', '=', 'v.id_kandidat')
                ->where('v.status_validasi_bahasa', 'belum_divalidasi')
                ->orderBy('v.id_kandidat', 'asc')
                ->limit(5)
                ->select('v.id_kandidat', 'k.lema_cirebon', 'k.konsep_indonesia', DB::raw("'Belum Divalidasi' as status"))
                ->get();
        } else {
            $tableTitle = "Kosakata Terbaru";
            $tableData = DB::table('kosakata as k')
                ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
                ->orderBy('k.id_kandidat', 'desc')
                ->limit(5)
                ->select('k.id_kandidat', 'k.lema_cirebon', 'k.konsep_indonesia', DB::raw("COALESCE(t.nama_tema, 'Tanpa tema') as status"))
                ->get();
        }

        return view('admin.dashboard', compact(
            'wordCount', 'themeCount', 'exampleCount', 'validationCount', 
            'pendingValidationCount', 'tableTitle', 'tableData'
        ));
    }
}
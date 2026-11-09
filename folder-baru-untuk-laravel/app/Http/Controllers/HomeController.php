<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Throwable;

class HomeController extends Controller
{
    public function index()
    {
        $dataError    = false;
        $themes       = collect();
        $words        = collect();
        $totalKosakata = 0;
        $totalTema     = 0;

        try {
            $themes = DB::table('tema as t')
                ->leftJoin('kosakata as k', 'k.id_tema', '=', 't.id_tema')
                ->select('t.nama_tema', DB::raw('COUNT(k.id_kandidat) as jumlah'))
                ->groupBy('t.id_tema', 't.nama_tema')
                ->orderByDesc('jumlah')
                ->orderBy('t.nama_tema')
                ->limit(6)
                ->get();

            $words = DB::table('kosakata as k')
                ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
                ->select('k.id_kandidat', 'k.lema_cirebon', 'k.konsep_indonesia', 'k.makna', 't.nama_tema')
                ->inRandomOrder()
                ->limit(4)
                ->get();

            $totalKosakata = DB::table('kosakata')->count();
            $totalTema     = DB::table('tema')->count();
        } catch (Throwable $e) {
            report($e);
            $dataError = true;
        }

        return view('home', compact(
            'dataError', 'themes', 'words', 'totalKosakata', 'totalTema'
        ));
    }
}
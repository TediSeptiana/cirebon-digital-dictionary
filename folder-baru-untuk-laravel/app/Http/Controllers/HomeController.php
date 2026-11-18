<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HomeController extends Controller
{
    public function index()
    {
        $dataError = false;
        $themes = collect();
        $words = collect();
        $featured = null;
        $totalKosakata = 0;
        $totalTema = 0;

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

            $highlights = Cache::remember('home.dictionary-highlights', now()->addMinutes(10), function (): array {
                // Cache arrays rather than database result objects for restricted cache unserialization.
                $dictionaryQuery = $this->dictionaryQuery();

                $words = (clone $dictionaryQuery)
                    ->inRandomOrder()
                    ->limit(8)
                    ->get()
                    ->map(static fn (object $word): array => (array) $word)
                    ->all();

                $featured = (clone $dictionaryQuery)
                    ->when(
                        $words !== [],
                        fn ($q) => $q->whereNotIn('k.id_kandidat', array_column($words, 'id_kandidat'))
                    )
                    ->inRandomOrder()
                    ->first();

                return [
                    'words' => $words,
                    'featured' => $featured === null ? null : (array) $featured,
                ];
            });

            $words = collect($highlights['words'])
                ->map(static fn (array $word): object => (object) $word);
            $featured = $highlights['featured'] === null
                ? null
                : (object) $highlights['featured'];

            // 4) Fallback: DB ≤ 8 kata → hero memakai kata pertama grid.
            //    Konsekuensi: 1 kata muncul dobel (hero + grid[0]).
            //    Dapat diterima sebagai keadaan abnormal; jangan pangkas grid.
            $featured = $featured ?? $words->first();

            // 5) Statistik
            $totalKosakata = DB::table('kosakata')->count();
            $totalTema = DB::table('tema')->count();
        } catch (Throwable $e) {
            report($e);
            $dataError = true;
            $featured = null;
            $words = collect();
            $themes = collect();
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

    private function dictionaryQuery(): Builder
    {
        return DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->select(
                'k.id_kandidat',
                'k.lema_cirebon',
                'k.konsep_indonesia',
                'k.makna',
                't.nama_tema'
            );
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriController extends Controller
{
    private const PER_PAGE = 18;

    private const THEME_ALIASES = [
        'alam'      => 'Alam, hewan, dan tumbuhan',
        'hewan'     => 'Alam, hewan, dan tumbuhan',
        'tumbuhan'  => 'Alam, hewan, dan tumbuhan',
        'kehidupan' => 'Kegiatan dan tindakan sehari-hari',
    ];

    public function index(Request $request)
    {
        $themes = DB::table('tema as t')
            ->leftJoin('kosakata as k', 'k.id_tema', '=', 't.id_tema')
            ->select('t.id_tema', 't.nama_tema', DB::raw('COUNT(k.id_kandidat) as jumlah'))
            ->groupBy('t.id_tema', 't.nama_tema')
            ->orderBy('t.nama_tema')
            ->get();

        $selectedTheme = trim((string) $request->query('tema', ''));
        $q             = trim((string) $request->query('q', ''));
        $themeExists   = false;
        $totalWords    = 0;
        $words         = null;

        // Cocokkan exact atau alias
        if ($selectedTheme !== '') {
            $themeExists = $this->resolveTheme($selectedTheme, $themes, $selectedTheme);
            if (! $themeExists) {
                $aliasKey = mb_strtolower($selectedTheme);
                if (isset(self::THEME_ALIASES[$aliasKey])) {
                    $themeExists = $this->resolveTheme(
                        self::THEME_ALIASES[$aliasKey], $themes, $selectedTheme
                    );
                }
            }
        }

        if ($themeExists) {
            $query = DB::table('kosakata as k')
                ->join('tema as t', 't.id_tema', '=', 'k.id_tema')
                ->where('t.nama_tema', $selectedTheme);

            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('k.lema_cirebon', 'ILIKE', $like)
                        ->orWhere('k.konsep_indonesia', 'ILIKE', $like)
                        ->orWhere('k.makna', 'ILIKE', $like);
                });
            }

            $words = $query
                ->select('k.id_kandidat', 'k.lema_cirebon', 'k.konsep_indonesia', 'k.makna')
                ->orderBy('k.lema_cirebon')
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            $totalWords = $words->total();
        }

        return view('kategori.index', [
            'themes'        => $themes,
            'selectedTheme' => $selectedTheme,
            'themeExists'   => $themeExists,
            'q'             => $q,
            'words'         => $words,
            'totalWords'    => $totalWords,
        ]);
    }

    /**
     * Cocokkan nama tema (case-insensitive) dengan data di database.
     * Mengubah $selectedTheme (by ref) jadi nama tema asli kalau match.
     */
    private function resolveTheme(string $candidate, $themes, string &$selectedTheme): bool
    {
        $needle = mb_strtolower($candidate);
        foreach ($themes as $theme) {
            if (mb_strtolower($theme->nama_tema) === $needle) {
                $selectedTheme = $theme->nama_tema;
                return true;
            }
        }
        return false;
    }
}
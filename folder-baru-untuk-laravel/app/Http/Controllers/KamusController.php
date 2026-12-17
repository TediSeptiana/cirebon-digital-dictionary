<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KamusController extends Controller
{
    private const PER_PAGE = 24;

    public function index(Request $request)
    {
        $letter = strtoupper(trim((string) $request->query('huruf', '')));
        if (! preg_match('/^[A-Z]$/', $letter)) {
            $letter = '';
        }

        $query = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->whereNotNull('k.lema_cirebon')
            ->where('k.lema_cirebon', '<>', '');

        if ($letter !== '') {
            $query->whereLike('k.lema_cirebon', $letter.'%');
        }

        $words = $query
            ->select(
                'k.id_kandidat',
                'k.lema_cirebon',
                'k.konsep_indonesia',
                'k.makna',
                DB::raw("COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema")
            )
            ->orderByRaw('LOWER(k.lema_cirebon)')
            ->orderBy('k.id_kandidat')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('kamus.index', [
            'letters' => range('A', 'Z'),
            'letter' => $letter,
            'words' => $words,
        ]);
    }

    public function show(string $id)
    {
        $word = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->where('k.id_kandidat', $id)
            ->select(
                'k.id_kandidat', 'k.konsep_indonesia', 'k.lema_cirebon',
                'k.makna', 'k.headword_asal', 'k.relation', 'k.catatan', 'k.audio_path',
                'k.kelas_kata', 'k.tingkat_tutur',
                't.nama_tema'
            )
            ->first();

        if (! $word) {
            return response()->view('kamus.show', [
                'notFound' => true,
                'word' => null,
                'examples' => collect(),
                'related' => collect(),
                'kataPengganti' => '',
            ], 404);
        }

        $word->audio_url = $word->audio_path
            ? Storage::disk('public')->url($word->audio_path)
            : null;

        $examples = DB::table('contoh')
            ->where('id_kandidat', $id)
            ->orderBy('id_contoh')
            ->get(['contoh_cirebon', 'terjemahan_contoh', 'status_contoh']);

        $headword = (string) ($word->headword_asal ?? '');
        $concept = (string) ($word->konsep_indonesia ?? '');

        $related = collect();
        if ($headword !== '' || $concept !== '') {
            $related = DB::table('kosakata')
                ->where('id_kandidat', '<>', $id)
                ->where(function ($q) use ($headword, $concept) {
                    if ($headword !== '') {
                        $q->orWhere(function ($sub) use ($headword) {
                            $sub->whereNotNull('headword_asal')
                                ->where('headword_asal', '<>', '')
                                ->where('headword_asal', $headword);
                        });
                    }
                    if ($concept !== '') {
                        $q->orWhere(function ($sub) use ($concept) {
                            $sub->whereNotNull('konsep_indonesia')
                                ->where('konsep_indonesia', $concept);
                        });
                    }
                })
                ->orderBy('konsep_indonesia')
                ->limit(4)
                ->get(['id_kandidat', 'konsep_indonesia', 'lema_cirebon', 'makna']);
        }

        $kataPengganti = trim((string) ($word->headword_asal ?? ''));
        if ($kataPengganti === '') {
            $kataPengganti = trim((string) ($word->lema_cirebon ?? ''));
        }

        return view('kamus.show', compact('word', 'examples', 'related', 'kataPengganti'))
            ->with('notFound', false);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class KamusController extends Controller
{
    public function show(string $id)
    {
        $word = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->where('k.id_kandidat', $id)
            ->select(
                'k.id_kandidat', 'k.konsep_indonesia', 'k.lema_cirebon',
                'k.makna', 'k.headword_asal', 'k.relation', 'k.catatan',
                't.nama_tema', 'k.qc_score', 'k.qc_status_detail'
            )
            ->first();

        if (! $word) {
            return response()->view('kamus.show', [
                'notFound'      => true,
                'word'          => null,
                'examples'      => collect(),
                'related'       => collect(),
                'kataPengganti' => '',
            ], 404);
        }

        $examples = DB::table('contoh')
            ->where('id_kandidat', $id)
            ->orderBy('id_contoh')
            ->get(['contoh_cirebon', 'terjemahan_contoh', 'status_contoh']);

        $headword = (string) ($word->headword_asal ?? '');
        $concept  = (string) ($word->konsep_indonesia ?? '');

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
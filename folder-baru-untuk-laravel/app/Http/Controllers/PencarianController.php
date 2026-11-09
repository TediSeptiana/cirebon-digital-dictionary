<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class PencarianController extends Controller
{
    private const PER_PAGE = 18;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $arah = (string) $request->query('arah', 'id-to-crb');
        if (! in_array($arah, ['id-to-crb', 'crb-to-id'], true)) {
            $arah = 'id-to-crb';
        }

        // Batasi panjang query untuk mencegah abuse.
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $words = null;
        $total = 0;
        $error = '';

        if ($q !== '') {
            try {
                // Escape wildcard % dan _ agar input user tidak diperlakukan sebagai wildcard.
                $escapedQ = str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\\%', '\\_'],
                    $q
                );
                $like = '%' . $escapedQ . '%';

                $query = DB::table('kosakata as k')
                    ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
                    ->select(
                        'k.id_kandidat',
                        'k.lema_cirebon',
                        'k.konsep_indonesia',
                        'k.makna',
                        DB::raw("COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema")
                    );

                if ($arah === 'id-to-crb') {
                    $query->where(function ($sub) use ($like) {
                        $sub->where('k.konsep_indonesia', 'ILIKE', $like)
                            ->orWhere('k.makna', 'ILIKE', $like);
                    });
                } else {
                    $query->where(function ($sub) use ($like) {
                        $sub->where('k.lema_cirebon', 'ILIKE', $like)
                            ->orWhere('k.headword_asal', 'ILIKE', $like);
                    });
                }

                $words = $query
                    ->orderBy('k.lema_cirebon')
                    ->paginate(self::PER_PAGE)
                    ->withQueryString();

                $total = $words->total();
            } catch (Throwable $ex) {
                report($ex);
                $error = 'Terjadi masalah saat mengambil hasil pencarian.';
            }
        }

        return view('pencarian.index', compact('q', 'arah', 'words', 'total', 'error'));
    }
}
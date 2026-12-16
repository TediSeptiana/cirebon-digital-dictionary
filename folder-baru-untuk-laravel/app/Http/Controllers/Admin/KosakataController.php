<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class KosakataController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $themes = DB::table('tema')->orderBy('nama_tema')->get();

        $query = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->select('k.id_kandidat', 'k.konsep_indonesia', 'k.lema_cirebon', 'k.makna', DB::raw("COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema"));

        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->whereLike('k.id_kandidat', $like)
                    ->orWhereLike('k.konsep_indonesia', $like)
                    ->orWhereLike('k.lema_cirebon', $like)
                    ->orWhereLike('k.makna', $like);
            });
        }

        $words = $query->orderBy('k.id_kandidat')->paginate(20)->withQueryString();

        return view('admin.kosakata.index', compact('words', 'themes', 'q'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'id_tema' => 'required|integer',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'makna' => 'nullable|string',
        ]);

        try {
            DB::table('kosakata')->insert($validated);
            return redirect()->route('admin.kosakata')->with('flash', 'Kosakata baru berhasil ditambahkan.');
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') { // Kode error PostgreSQL untuk Unique Violation
                return back()->with('flash_error', 'Gagal: ID Kandidat "' . $request->id_kandidat . '" sudah digunakan.');
            }
            throw $e;
        }
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'makna' => 'nullable|string',
        ]);

        $updated = DB::table('kosakata')
            ->where('id_kandidat', $request->id_kandidat)
            ->update([
                'konsep_indonesia' => $validated['konsep_indonesia'],
                'lema_cirebon' => $validated['lema_cirebon'],
                'makna' => $validated['makna'],
            ]);

        $msg = $updated > 0 ? 'Kosakata berhasil diperbarui.' : 'Tidak ada perubahan pada kosakata.';
        return redirect()->route('admin.kosakata')->with('flash', $msg);
    }

    public function detail(string $id)
    {
        $word = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->where('k.id_kandidat', $id)
            ->select(
                'k.*',
                't.nama_tema'
            )
            ->first();

        if (! $word) {
            return redirect()->route('admin.kosakata')
                ->with('flash_error', 'Kosakata tidak ditemukan.');
        }

        $themes = DB::table('tema')->orderBy('nama_tema')->get();
        $examples = DB::table('contoh')
            ->where('id_kandidat', $id)
            ->orderBy('id_contoh')
            ->get();

        return view('admin.kosakata.detail', compact('word', 'themes', 'examples'));
    }

    public function updateDetail(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'id_tema' => 'required|integer',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'makna' => 'nullable|string',
            'headword_asal' => 'nullable|string',
            'relation' => 'nullable|string',
            'catatan' => 'nullable|string',
            'qc_score' => 'nullable|numeric|min:0|max:100',
            'qc_status_detail' => 'nullable|string',
        ]);

        $updated = DB::table('kosakata')
            ->where('id_kandidat', $validated['id_kandidat'])
            ->update([
                'id_tema' => $validated['id_tema'],
                'konsep_indonesia' => $validated['konsep_indonesia'],
                'lema_cirebon' => $validated['lema_cirebon'],
                'makna' => $validated['makna'],
                'headword_asal' => $validated['headword_asal'],
                'relation' => $validated['relation'],
                'catatan' => $validated['catatan'],
                'qc_score' => $validated['qc_score'],
                'qc_status_detail' => $validated['qc_status_detail'],
            ]);

        $message = $updated > 0
            ? 'Detail kosakata berhasil diperbarui.'
            : 'Tidak ada perubahan pada detail kosakata.';

        return redirect()
            ->route('admin.kosakata.detail', $validated['id_kandidat'])
            ->with('flash', $message);
    }

    public function destroy(Request $request)
    {
        $id = $request->id_kandidat;

        if ($id) {
            // Gunakan Transaction karena kita menghapus data kosakata dan data terkait
            DB::transaction(function () use ($id) {
                DB::table('contoh')->where('id_kandidat', $id)->delete();
                DB::table('kosakata')->where('id_kandidat', $id)->delete();
            });
            return redirect()->route('admin.kosakata')->with('flash', 'Kosakata beserta data terkait berhasil dihapus.');
        }

        return redirect()->route('admin.kosakata')->with('flash_error', 'Gagal menghapus data.');
    }

    public function export()
    {
        $exportData = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->select('k.id_kandidat', 't.nama_tema', 'k.konsep_indonesia', 'k.lema_cirebon', 'k.makna', 'k.headword_asal', 'k.relation', 'k.catatan', 'k.qc_score', 'k.qc_status_detail')
            ->orderBy('k.id_kandidat')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="kamus_cirebon_' . date('Ymd_His') . '.csv"',
        ];

        return response()->streamDownload(function () use ($exportData) {
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); // BOM untuk Excel

            fputcsv($output, ['id_kandidat', 'tema', 'konsep_indonesia', 'lema_cirebon', 'makna', 'headword_asal', 'relation', 'catatan', 'qc_score', 'qc_status_detail']);

            foreach ($exportData as $row) {
                // Netralkan formula berbahaya untuk keamanan Excel
                $safe = fn($v) => preg_match('/^[\t\r\n ]*[=+\-@]/u', (string)$v) ? "'" . $v : $v;

                fputcsv($output, [
                    $safe($row->id_kandidat), $safe($row->nama_tema), $safe($row->konsep_indonesia),
                    $safe($row->lema_cirebon), $safe($row->makna), $safe($row->headword_asal),
                    $safe($row->relation), $safe($row->catatan), $safe($row->qc_score), $safe($row->qc_status_detail),
                ]);
            }
            fclose($output);
        }, 'kamus_cirebon_' . date('Ymd_His') . '.csv', $headers);
    }
}

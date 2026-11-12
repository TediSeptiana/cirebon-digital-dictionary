<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportController extends Controller
{
    public function index()
    {
        $count = DB::table('staging_csv')->count();
        return view('admin.import.index', compact('count'));
    }

    public function upload(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // Max 10MB
        ]);

        $file = $request->file('csv_file');
        $fh = fopen($file->getRealPath(), 'rb');
        $headers = $fh ? fgetcsv($fh, 0, ',') : false;

        if (!$fh || !$headers || count($headers) < 2) {
            if ($fh) fclose($fh);
            return back()->with('flash_error', 'Header CSV tidak terbaca. Pastikan file memakai delimiter koma dan memiliki header.');
        }

        // Bersihkan BOM dan spasi pada header
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
        $headers = array_map(fn($v) => trim((string)$v, " \t\n\r\0\x0B\""), $headers);

        // Ambil kolom yang valid di staging_csv
        $stagingColumns = Schema::getColumnListing('staging_csv');
        $columns = array_values(array_intersect($headers, $stagingColumns));

        if (!in_array('id_kandidat', $columns, true)) {
            fclose($fh);
            return back()->with('flash_error', 'Kolom id_kandidat tidak ditemukan di CSV atau tabel staging.');
        }

        $missing = array_values(array_diff($headers, $stagingColumns));
        $inserted = 0; $skipped = 0;

        try {
            DB::beginTransaction();

            while (($row = fgetcsv($fh, 0, ',')) !== false) {
                if (count($row) === 1 && trim((string)$row[0]) === '') continue;
                if (count($row) !== count($headers)) { $skipped++; continue; }

                $values = [];
                foreach ($columns as $col) {
                    $index = array_search($col, $headers, true);
                    $val = ($index === false) ? null : $row[$index];
                    $values[$col] = ($val === '') ? null : $val;
                }

                DB::table('staging_csv')->insert($values);
                $inserted++;
            }
            DB::commit();
            fclose($fh);

            $msg = "Upload berhasil: {$inserted} baris masuk ke staging_csv.";
            if ($skipped) $msg .= " {$skipped} baris dilewati.";
            if ($missing) $msg .= " Kolom diabaikan: " . implode(', ', $missing) . ".";

            return back()->with('flash_success', $msg);

        } catch (Throwable $ex) {
            DB::rollBack();
            if ($fh) fclose($fh);
            report($ex);
            return back()->with('flash_error', 'Upload gagal diproses. Periksa format CSV Anda.');
        }
    }

    public function clear()
    {
        try {
            DB::table('staging_csv')->truncate();
            return back()->with('flash_success', 'Data di staging berhasil dibersihkan.');
        } catch (Throwable $ex) {
            report($ex);
            return back()->with('flash_error', 'Gagal membersihkan staging.');
        }
    }

    public function promote()
    {
        $stagingRows = DB::table('staging_csv')->get();

        if ($stagingRows->isEmpty()) {
            return back()->with('flash_error', 'Tabel staging kosong. Tidak ada data untuk diproses.');
        }

        try {
            DB::beginTransaction();
            $processed = 0;

            foreach ($stagingRows as $row) {
                $id = trim((string)($row->id_kandidat ?? ''));
                if ($id === '') continue;

                if (mb_strlen($id) > 20) {
                    throw new \Exception("Gagal: ID Kandidat '{$id}' terlalu panjang. Maksimal 20 karakter.");
                }

                // 1. Handle Tema
                $id_tema = null;
                $temaName = trim((string)($row->tema ?? ''));
                if ($temaName !== '') {
                    DB::table('tema')->insertOrIgnore(['nama_tema' => $temaName]);
                    $id_tema = DB::table('tema')->where('nama_tema', $temaName)->value('id_tema');
                }

                // 2. Handle Kosakata (Update jika ada, Insert jika belum)
                DB::table('kosakata')->updateOrInsert(
                    ['id_kandidat' => $id],
                    [
                        'id_tema' => $id_tema,
                        'konsep_indonesia' => trim((string)($row->konsep_indonesia ?? '')),
                        'lema_cirebon' => trim((string)($row->lema_cirebon ?? '')),
                        'makna' => trim((string)($row->makna_dari_csv ?? '')),
                        'headword_asal' => trim((string)($row->headword_asal ?? '')),
                        'relation' => trim((string)($row->relation ?? '')),
                        'catatan' => trim((string)($row->catatan ?? '')),
                        'qc_score' => !empty($row->qc_score) ? $row->qc_score : null,
                        'qc_status_detail' => trim((string)($row->qc_status_detail ?? '')),
                    ]
                );

                // 3. Handle Contoh (Hanya Insert jika id_kandidat belum ada di tabel contoh)
                if (!DB::table('contoh')->where('id_kandidat', $id)->exists()) {
                    DB::table('contoh')->insert([
                        'id_kandidat' => $id,
                        'contoh_cirebon' => trim((string)($row->contoh_cirebon ?? '')),
                        'terjemahan_contoh' => trim((string)($row->terjemahan_contoh ?? '')),
                        'status_contoh' => trim((string)($row->status_contoh ?? '')),
                    ]);
                }

                // 4. Handle Validasi (Hanya Insert jika belum ada)
                if (!DB::table('validasi')->where('id_kandidat', $id)->exists()) {
                    DB::table('validasi')->insert([
                        'id_kandidat' => $id,
                        'status_seleksi' => trim((string)($row->status_seleksi ?? '')),
                        'status_validasi_bahasa' => trim((string)($row->status_validasi_bahasa ?? 'belum_divalidasi')),
                    ]);
                }

                $processed++;
            }

            // Kosongkan staging setelah sukses
            DB::table('staging_csv')->truncate();
            DB::commit();

            return back()->with('flash_success', "Berhasil memproses {$processed} baris ke tabel utama. Staging kini kosong.");

        } catch (Throwable $ex) {
            DB::rollBack();
            report($ex);
            return back()->with('flash_error', 'Gagal memproses data: ' . $ex->getMessage());
        }
    }
}

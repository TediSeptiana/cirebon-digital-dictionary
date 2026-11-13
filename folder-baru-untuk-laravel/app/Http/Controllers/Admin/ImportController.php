<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        if (! DB::table('staging_csv')->exists()) {
            return back()->with('flash_error', 'Tabel staging kosong. Tidak ada data untuk diproses.');
        }

        try {
            DB::beginTransaction();
            $processed = 0;

            DB::table('staging_csv')
                ->orderBy('id_kandidat')
                ->chunk(500, function (Collection $stagingRows) use (&$processed): void {
                    $processed += $this->promoteStagingChunk($stagingRows);
                });

            DB::table('staging_csv')->delete();
            DB::commit();

            return back()->with('flash_success', "Berhasil memproses {$processed} baris ke tabel utama. Staging kini kosong.");

        } catch (Throwable $ex) {
            DB::rollBack();
            report($ex);

            return back()->with('flash_error', 'Gagal memproses data: '.$ex->getMessage());
        }
    }

    private function promoteStagingChunk(Collection $stagingRows): int
    {
        $firstRowsById = [];
        $lastRowsById = [];
        $themeNames = [];
        $processed = 0;

        foreach ($stagingRows as $row) {
            $id = trim((string) ($row->id_kandidat ?? ''));

            if ($id === '') {
                continue;
            }

            if (mb_strlen($id) > 20) {
                throw new \RuntimeException("Gagal: ID Kandidat '{$id}' terlalu panjang. Maksimal 20 karakter.");
            }

            $firstRowsById[$id] ??= $row;
            $lastRowsById[$id] = $row;

            $themeName = trim((string) ($row->tema ?? ''));

            if ($themeName !== '') {
                $themeNames[$themeName] = true;
            }

            $processed++;
        }

        if ($lastRowsById === []) {
            return $processed;
        }

        $themeIdsByName = [];

        if ($themeNames !== []) {
            $names = array_keys($themeNames);

            DB::table('tema')->insertOrIgnore(
                array_map(fn (string $name): array => ['nama_tema' => $name], $names)
            );

            $themeIdsByName = DB::table('tema')
                ->whereIn('nama_tema', $names)
                ->pluck('id_tema', 'nama_tema')
                ->all();
        }

        $wordRows = [];

        foreach ($lastRowsById as $id => $row) {
            $themeName = trim((string) ($row->tema ?? ''));

            $wordRows[] = [
                'id_kandidat' => $id,
                'id_tema' => $themeName === '' ? null : ($themeIdsByName[$themeName] ?? null),
                'konsep_indonesia' => trim((string) ($row->konsep_indonesia ?? '')),
                'lema_cirebon' => trim((string) ($row->lema_cirebon ?? '')),
                'makna' => trim((string) ($row->makna_dari_csv ?? '')),
                'headword_asal' => trim((string) ($row->headword_asal ?? '')),
                'relation' => trim((string) ($row->relation ?? '')),
                'catatan' => trim((string) ($row->catatan ?? '')),
                'qc_score' => ! empty($row->qc_score) ? $row->qc_score : null,
                'qc_status_detail' => trim((string) ($row->qc_status_detail ?? '')),
            ];
        }

        DB::table('kosakata')->upsert(
            $wordRows,
            ['id_kandidat'],
            [
                'id_tema',
                'konsep_indonesia',
                'lema_cirebon',
                'makna',
                'headword_asal',
                'relation',
                'catatan',
                'qc_score',
                'qc_status_detail',
            ]
        );

        $ids = array_keys($lastRowsById);
        $existingExampleIds = array_fill_keys(
            DB::table('contoh')->whereIn('id_kandidat', $ids)->pluck('id_kandidat')->all(),
            true
        );
        $existingValidationIds = array_fill_keys(
            DB::table('validasi')->whereIn('id_kandidat', $ids)->pluck('id_kandidat')->all(),
            true
        );
        $exampleRows = [];
        $validationRows = [];

        foreach ($firstRowsById as $id => $row) {
            if (! isset($existingExampleIds[$id])) {
                $exampleRows[] = [
                    'id_kandidat' => $id,
                    'contoh_cirebon' => trim((string) ($row->contoh_cirebon ?? '')),
                    'terjemahan_contoh' => trim((string) ($row->terjemahan_contoh ?? '')),
                    'status_contoh' => trim((string) ($row->status_contoh ?? '')),
                ];
            }

            if (! isset($existingValidationIds[$id])) {
                $validationRows[] = [
                    'id_kandidat' => $id,
                    'status_seleksi' => trim((string) ($row->status_seleksi ?? '')),
                    'status_validasi_bahasa' => trim((string) ($row->status_validasi_bahasa ?? 'belum_divalidasi')),
                ];
            }
        }

        if ($exampleRows !== []) {
            DB::table('contoh')->insert($exampleRows);
        }

        if ($validationRows !== []) {
            DB::table('validasi')->insert($validationRows);
        }

        return $processed;
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->createImportSchema();
    }

    public function test_promote_imports_in_chunks_and_preserves_existing_related_records(): void
    {
        DB::table('tema')->insert([
            'nama_tema' => 'Tema lama',
        ]);
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K0001',
            'id_tema' => 1,
            'konsep_indonesia' => 'Konsep lama',
            'lema_cirebon' => 'Lema lama',
        ]);
        DB::table('contoh')->insert([
            'id_kandidat' => 'K0001',
            'contoh_cirebon' => 'Contoh lama',
        ]);
        DB::table('validasi')->insert([
            'id_kandidat' => 'K0001',
            'status_validasi_bahasa' => 'valid',
        ]);
        DB::table('staging_csv')->insert([
            $this->stagingRow('K0001', [
                'tema' => 'Tema lama',
                'konsep_indonesia' => 'Konsep diperbarui',
                'lema_cirebon' => 'Lema diperbarui',
                'contoh_cirebon' => 'Contoh baru yang tidak boleh ditambahkan',
                'status_validasi_bahasa' => 'belum_divalidasi',
            ]),
            $this->stagingRow('K0002', [
                'tema' => 'Tema baru',
                'konsep_indonesia' => 'Konsep baru',
                'lema_cirebon' => 'Lema baru',
                'contoh_cirebon' => 'Contoh baru',
                'status_validasi_bahasa' => 'belum_divalidasi',
            ]),
        ]);

        $response = $this->actingAs(new AdminUser, 'admin')
            ->post('/admin/import/promote');

        $response->assertSessionHas('flash_success', 'Berhasil memproses 2 baris ke tabel utama. Staging kini kosong.');
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0001',
            'konsep_indonesia' => 'Konsep diperbarui',
        ]);
        $this->assertDatabaseHas('contoh', [
            'id_kandidat' => 'K0001',
            'contoh_cirebon' => 'Contoh lama',
        ]);
        $this->assertDatabaseHas('validasi', [
            'id_kandidat' => 'K0001',
            'status_validasi_bahasa' => 'valid',
        ]);
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0002',
            'konsep_indonesia' => 'Konsep baru',
        ]);
        $this->assertDatabaseCount('staging_csv', 0);
    }

    public function test_promote_processes_more_than_one_chunk_without_per_row_related_queries(): void
    {
        $stagingRows = [];

        for ($index = 1; $index <= 501; $index++) {
            $stagingRows[] = $this->stagingRow('K'.str_pad((string) $index, 4, '0', STR_PAD_LEFT));
        }

        DB::table('staging_csv')->insert($stagingRows);
        $relatedTableQueries = [];

        DB::listen(function (QueryExecuted $query) use (&$relatedTableQueries): void {
            $sql = strtolower($query->sql);

            if (str_contains($sql, 'contoh') || str_contains($sql, 'validasi')) {
                $relatedTableQueries[] = $sql;
            }
        });

        $response = $this->actingAs(new AdminUser, 'admin')
            ->post('/admin/import/promote');
        $promotionRelatedQueryCount = count($relatedTableQueries);

        $response->assertSessionHas('flash_success', 'Berhasil memproses 501 baris ke tabel utama. Staging kini kosong.');
        $this->assertDatabaseCount('kosakata', 501);
        $this->assertDatabaseCount('contoh', 501);
        $this->assertDatabaseCount('validasi', 501);
        $this->assertDatabaseCount('staging_csv', 0);
        $this->assertLessThanOrEqual(8, $promotionRelatedQueryCount);
    }

    public function test_promote_rolls_back_all_chunks_when_a_later_chunk_contains_an_invalid_id(): void
    {
        $stagingRows = [];

        for ($index = 1; $index <= 500; $index++) {
            $stagingRows[] = $this->stagingRow('K'.str_pad((string) $index, 4, '0', STR_PAD_LEFT));
        }

        $stagingRows[] = $this->stagingRow(str_repeat('K', 21));
        DB::table('staging_csv')->insert($stagingRows);

        $response = $this->actingAs(new AdminUser, 'admin')
            ->post('/admin/import/promote');

        $response->assertSessionHas('flash_error', "Gagal memproses data: Gagal: ID Kandidat '".str_repeat('K', 21)."' terlalu panjang. Maksimal 20 karakter.");
        $this->assertDatabaseCount('kosakata', 0);
        $this->assertDatabaseCount('contoh', 0);
        $this->assertDatabaseCount('validasi', 0);
        $this->assertDatabaseCount('staging_csv', 501);
    }

    private function stagingRow(string $id, array $overrides = []): array
    {
        return array_merge([
            'id_kandidat' => $id,
            'tema' => null,
            'konsep_indonesia' => 'Konsep',
            'lema_cirebon' => 'Lema',
            'makna_dari_csv' => 'Makna',
            'contoh_cirebon' => 'Contoh',
            'terjemahan_contoh' => 'Translation',
            'headword_asal' => null,
            'relation' => null,
            'status_seleksi' => null,
            'status_validasi_bahasa' => null,
            'status_contoh' => null,
            'catatan' => null,
            'qc_score' => null,
            'qc_status_detail' => null,
        ], $overrides);
    }

    private function createImportSchema(): void
    {
        Schema::create('tema', function (Blueprint $table): void {
            $table->increments('id_tema');
            $table->string('nama_tema', 100)->unique();
        });

        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat', 20)->primary();
            $table->integer('id_tema')->nullable();
            $table->string('konsep_indonesia', 255)->nullable();
            $table->string('lema_cirebon', 255)->nullable();
            $table->text('makna')->nullable();
            $table->string('headword_asal', 255)->nullable();
            $table->string('relation', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->string('qc_status_detail', 50)->nullable();
        });

        Schema::create('contoh', function (Blueprint $table): void {
            $table->increments('id_contoh');
            $table->string('id_kandidat', 20)->nullable();
            $table->text('contoh_cirebon')->nullable();
            $table->text('terjemahan_contoh')->nullable();
            $table->string('status_contoh', 50)->nullable();
        });

        Schema::create('validasi', function (Blueprint $table): void {
            $table->increments('id_validasi');
            $table->string('id_kandidat', 20)->nullable()->unique();
            $table->string('status_seleksi', 50)->nullable();
            $table->string('status_validasi_bahasa', 50)->nullable();
        });

        Schema::create('staging_csv', function (Blueprint $table): void {
            $table->text('id_kandidat')->nullable();
            $table->text('tema')->nullable();
            $table->text('konsep_indonesia')->nullable();
            $table->text('lema_cirebon')->nullable();
            $table->text('makna_dari_csv')->nullable();
            $table->text('contoh_cirebon')->nullable();
            $table->text('terjemahan_contoh')->nullable();
            $table->text('headword_asal')->nullable();
            $table->text('relation')->nullable();
            $table->text('status_seleksi')->nullable();
            $table->text('status_validasi_bahasa')->nullable();
            $table->text('status_contoh')->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->text('qc_status_detail')->nullable();
        });
    }
}

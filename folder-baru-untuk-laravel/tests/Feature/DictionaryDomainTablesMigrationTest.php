<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DictionaryDomainTablesMigrationTest extends TestCase
{
    public function test_kosakata_metadata_migration_adds_nullable_fields_and_rolls_back_without_losing_rows(): void
    {
        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat', 20)->primary();
            $table->string('lema_cirebon', 255)->nullable();
        });
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K0003',
            'lema_cirebon' => 'Mangan',
        ]);

        $migration = require database_path('migrations/2026_12_17_072801_add_kelas_kata_and_tingkat_tutur_to_kosakata_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('kosakata', 'kelas_kata'));
        $this->assertTrue(Schema::hasColumn('kosakata', 'tingkat_tutur'));
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0003',
            'kelas_kata' => null,
            'tingkat_tutur' => null,
        ]);

        $migration->down();

        $this->assertFalse(Schema::hasColumn('kosakata', 'kelas_kata'));
        $this->assertFalse(Schema::hasColumn('kosakata', 'tingkat_tutur'));
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0003',
            'lema_cirebon' => 'Mangan',
        ]);
    }

    public function test_audio_path_migration_adds_nullable_column_and_rollback_removes_it(): void
    {
        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat', 20)->primary();
        });
        DB::table('kosakata')->insert(['id_kandidat' => 'K0001']);

        $migration = require database_path('migrations/2026_12_17_050834_add_audio_path_to_kosakata_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('kosakata', 'audio_path'));
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0001',
            'audio_path' => null,
        ]);

        $migration->down();

        $this->assertFalse(Schema::hasColumn('kosakata', 'audio_path'));
        $this->assertDatabaseHas('kosakata', ['id_kandidat' => 'K0001']);
    }

    public function test_qc_migration_drops_columns_and_rollback_restores_them_without_losing_other_data(): void
    {
        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat', 20)->primary();
            $table->string('audio_path')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->string('qc_status_detail', 50)->nullable();
        });
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K0002',
            'audio_path' => 'audio/k0002.mp3',
            'qc_score' => 95.50,
            'qc_status_detail' => 'valid',
        ]);

        $migration = require database_path('migrations/2026_12_17_053422_remove_qc_fields_from_kosakata_table.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('kosakata', 'qc_score'));
        $this->assertFalse(Schema::hasColumn('kosakata', 'qc_status_detail'));
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0002',
            'audio_path' => 'audio/k0002.mp3',
        ]);

        $migration->down();

        $this->assertTrue(Schema::hasColumn('kosakata', 'qc_score'));
        $this->assertTrue(Schema::hasColumn('kosakata', 'qc_status_detail'));
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K0002',
            'audio_path' => 'audio/k0002.mp3',
            'qc_score' => null,
            'qc_status_detail' => null,
        ]);
    }

    public function test_dictionary_migrations_create_tables_and_remove_staging_csv_on_sqlite(): void
    {
        $migration = require database_path('migrations/2026_11_13_035430_create_dictionary_domain_tables.php');
        $migration->up();

        foreach (['admin_users', 'tema', 'kosakata', 'contoh', 'staging_csv'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to be created.");
        }
        $this->assertFalse(Schema::hasTable('validasi'));

        $removeStagingCsvMigration = require database_path('migrations/2026_12_17_033609_drop_staging_csv_table.php');
        $removeStagingCsvMigration->up();

        $this->assertFalse(Schema::hasTable('staging_csv'));

        $removeStagingCsvMigration->down();
        $this->assertTrue(Schema::hasTable('staging_csv'));

        $this->assertSame(
            [
                'id_kandidat',
                'id_tema',
                'konsep_indonesia',
                'lema_cirebon',
                'makna',
                'headword_asal',
                'relation',
                'catatan',
                'qc_score',
                'qc_status_detail',
            ],
            Schema::getColumnListing('kosakata')
        );

        $migration->down();

        foreach (['admin_users', 'tema', 'kosakata', 'contoh', 'staging_csv'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Expected {$table} table to be dropped.");
        }
    }
}

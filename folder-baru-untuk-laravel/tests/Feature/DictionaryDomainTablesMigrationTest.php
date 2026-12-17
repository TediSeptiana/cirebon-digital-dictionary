<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DictionaryDomainTablesMigrationTest extends TestCase
{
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

<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DictionaryDomainTablesMigrationTest extends TestCase
{
    public function test_dictionary_domain_migration_creates_tables_on_sqlite(): void
    {
        $migration = require database_path('migrations/2026_11_13_035430_create_dictionary_domain_tables.php');
        $migration->up();

        foreach (['admin_users', 'tema', 'kosakata', 'contoh', 'staging_csv'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to be created.");
        }
        $this->assertFalse(Schema::hasTable('validasi'));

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

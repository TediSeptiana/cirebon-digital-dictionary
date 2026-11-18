<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        $existingIndexes = DB::table('pg_indexes')
            ->whereRaw('schemaname = current_schema()')
            ->pluck('indexname')
            ->all();

        $indexes = [
            ['idx_kosakata_headword_trgm', 'idx_kosakata_search_headword_trgm', 'headword_asal'],
            ['idx_kosakata_konsep_trgm', 'idx_kosakata_search_konsep_trgm', 'konsep_indonesia'],
            ['idx_kosakata_lema_trgm', 'idx_kosakata_search_lema_trgm', 'lema_cirebon'],
            ['idx_kosakata_makna_trgm', 'idx_kosakata_search_makna_trgm', 'makna'],
        ];

        foreach ($indexes as [$existingIndex, $searchIndex, $column]) {
            if (in_array($existingIndex, $existingIndexes, true)
                || in_array($searchIndex, $existingIndexes, true)) {
                continue;
            }

            DB::statement("CREATE INDEX {$searchIndex} ON kosakata USING gin ({$column} gin_trgm_ops)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([
            'idx_kosakata_search_headword_trgm',
            'idx_kosakata_search_konsep_trgm',
            'idx_kosakata_search_lema_trgm',
            'idx_kosakata_search_makna_trgm',
        ] as $index) {
            DB::statement("DROP INDEX IF EXISTS {$index}");
        }

        // pg_trgm may be shared by other application indexes, so it is intentionally retained.
    }
};

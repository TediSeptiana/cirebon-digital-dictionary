<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 80)->unique();
            $table->text('password_hash');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('tema', function (Blueprint $table): void {
            $table->increments('id_tema');
            $table->string('nama_tema', 100)->unique();
        });

        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat', 20)->primary();
            $table->unsignedInteger('id_tema')->nullable();
            $table->string('konsep_indonesia', 255)->nullable();
            $table->string('lema_cirebon', 255)->nullable();
            $table->text('makna')->nullable();
            $table->string('headword_asal', 255)->nullable();
            $table->string('relation', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->string('qc_status_detail', 50)->nullable();
            $table->foreign('id_tema')->references('id_tema')->on('tema');
            $table->index('id_tema', 'idx_kosakata_tema');
        });

        Schema::create('contoh', function (Blueprint $table): void {
            $table->increments('id_contoh');
            $table->string('id_kandidat', 20)->nullable();
            $table->text('contoh_cirebon')->nullable();
            $table->text('terjemahan_contoh')->nullable();
            $table->string('status_contoh', 50)->nullable();
            $table->foreign('id_kandidat')->references('id_kandidat')->on('kosakata');
            $table->index('id_kandidat', 'idx_contoh_kandidat');
        });

        Schema::create('validasi', function (Blueprint $table): void {
            $table->increments('id_validasi');
            $table->string('id_kandidat', 20)->nullable()->unique();
            $table->string('status_seleksi', 50)->nullable();
            $table->string('status_validasi_bahasa', 50)->nullable();
            $table->foreign('id_kandidat')->references('id_kandidat')->on('kosakata');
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

        if (DB::connection()->getDriverName() === 'pgsql'
            && DB::table('pg_extension')->where('extname', 'pg_trgm')->exists()) {
            DB::statement('CREATE INDEX idx_kosakata_konsep ON kosakata (LOWER(konsep_indonesia))');
            DB::statement('CREATE INDEX idx_kosakata_lema ON kosakata (LOWER(lema_cirebon))');
            DB::statement('CREATE INDEX idx_kosakata_headword_trgm ON kosakata USING gin (headword_asal gin_trgm_ops)');
            DB::statement('CREATE INDEX idx_kosakata_konsep_trgm ON kosakata USING gin (konsep_indonesia gin_trgm_ops)');
            DB::statement('CREATE INDEX idx_kosakata_lema_trgm ON kosakata USING gin (lema_cirebon gin_trgm_ops)');
            DB::statement('CREATE INDEX idx_kosakata_makna_trgm ON kosakata USING gin (makna gin_trgm_ops)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staging_csv');
        Schema::dropIfExists('validasi');
        Schema::dropIfExists('contoh');
        Schema::dropIfExists('kosakata');
        Schema::dropIfExists('tema');
        Schema::dropIfExists('admin_users');
    }
};

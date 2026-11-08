<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================
        // 1. TABEL TEMA (induk, tanpa FK)
        // ============================================
        Schema::create('tema', function (Blueprint $table) {
            $table->increments('id_tema');
            $table->string('nama_tema', 100)->unique();
        });

        // ============================================
        // 2. TABEL KOSAKATA (FK ke tema)
        // ============================================
        Schema::create('kosakata', function (Blueprint $table) {
            $table->string('id_kandidat', 20)->primary();
            $table->integer('id_tema')->nullable();
            $table->string('konsep_indonesia', 255);
            $table->string('lema_cirebon', 255);
            $table->text('makna')->nullable();
            $table->string('headword_asal', 255)->nullable();
            $table->string('relation', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->string('qc_status_detail', 50)->nullable();

            $table->foreign('id_tema')
                  ->references('id_tema')->on('tema')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');

            $table->index('id_tema', 'idx_kosakata_tema');
        });

        // ============================================
        // 3. TABEL CONTOH (FK ke kosakata, CASCADE)
        // ============================================
        Schema::create('contoh', function (Blueprint $table) {
            $table->increments('id_contoh');
            $table->string('id_kandidat', 20);
            $table->text('contoh_cirebon')->nullable();
            $table->text('terjemahan_contoh')->nullable();
            $table->string('status_contoh', 50)->nullable();

            $table->foreign('id_kandidat')
                  ->references('id_kandidat')->on('kosakata')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');

            $table->index('id_kandidat', 'idx_contoh_kandidat');
        });

        // ============================================
        // 4. TABEL VALIDASI (FK ke kosakata, CASCADE, UNIQUE 1:1)
        // ============================================
        Schema::create('validasi', function (Blueprint $table) {
            $table->increments('id_validasi');
            $table->string('id_kandidat', 20)->unique();
            $table->string('status_seleksi', 50)->nullable();
            $table->string('status_validasi_bahasa', 50)->nullable();

            $table->foreign('id_kandidat')
                  ->references('id_kandidat')->on('kosakata')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');
        });

        // ============================================
        // 5. TABEL ADMIN USERS (standalone)
        // ============================================
        Schema::create('admin_users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('username', 80)->unique();
            $table->text('password_hash');
            $table->timestampTz('created_at')->useCurrent();
        });

        // ============================================
        // 6. TABEL STAGING CSV (semua nullable, tanpa PK)
        // ============================================
        Schema::create('staging_csv', function (Blueprint $table) {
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

        // ============================================
        // 7. EXTENSION & INDEX KHUSUS POSTGRESQL
        // ============================================
        // pg_trgm: untuk pencarian fuzzy (ILIKE '%...%' cepat)
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // Functional index (case-insensitive)
        DB::statement('CREATE INDEX idx_kosakata_konsep ON kosakata (lower(konsep_indonesia))');
        DB::statement('CREATE INDEX idx_kosakata_lema   ON kosakata (lower(lema_cirebon))');

        // Trigram index (fuzzy search)
        DB::statement('CREATE INDEX idx_kosakata_konsep_trgm   ON kosakata USING gin (konsep_indonesia gin_trgm_ops)');
        DB::statement('CREATE INDEX idx_kosakata_lema_trgm     ON kosakata USING gin (lema_cirebon gin_trgm_ops)');
        DB::statement('CREATE INDEX idx_kosakata_makna_trgm    ON kosakata USING gin (makna gin_trgm_ops)');
        DB::statement('CREATE INDEX idx_kosakata_headword_trgm ON kosakata USING gin (headword_asal gin_trgm_ops)');

        // ============================================
        // 8. VIEW v_kamus (gabungan kosakata + tema + contoh + validasi)
        // ============================================
        DB::statement("
            CREATE VIEW v_kamus AS
            SELECT
                k.id_kandidat,
                k.konsep_indonesia,
                k.lema_cirebon,
                k.makna,
                k.headword_asal,
                k.relation,
                k.qc_score,
                k.qc_status_detail,
                t.nama_tema,
                c.contoh_cirebon,
                c.terjemahan_contoh,
                c.status_contoh,
                v.status_seleksi,
                v.status_validasi_bahasa
            FROM kosakata k
            LEFT JOIN tema t     ON t.id_tema = k.id_tema
            LEFT JOIN contoh c   ON c.id_kandidat = k.id_kandidat
            LEFT JOIN validasi v ON v.id_kandidat = k.id_kandidat
        ");
    }

    public function down(): void
    {
        // Urutan DROP dibalik: view → tabel anak → tabel induk
        DB::statement('DROP VIEW IF EXISTS v_kamus');

        Schema::dropIfExists('staging_csv');
        Schema::dropIfExists('admin_users');
        Schema::dropIfExists('validasi');
        Schema::dropIfExists('contoh');
        Schema::dropIfExists('kosakata');
        Schema::dropIfExists('tema');

        // Extension sengaja tidak di-drop (mungkin dipakai DB lain)
    }
};
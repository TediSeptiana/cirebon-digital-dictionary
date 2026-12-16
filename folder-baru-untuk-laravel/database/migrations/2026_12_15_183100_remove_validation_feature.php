<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('validasi');

        if (Schema::hasTable('staging_csv')) {
            Schema::table('staging_csv', function (Blueprint $table): void {
                if (Schema::hasColumn('staging_csv', 'status_seleksi')) {
                    $table->dropColumn('status_seleksi');
                }
                if (Schema::hasColumn('staging_csv', 'status_validasi_bahasa')) {
                    $table->dropColumn('status_validasi_bahasa');
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('validasi')) {
            Schema::create('validasi', function (Blueprint $table): void {
                $table->increments('id_validasi');
                $table->string('id_kandidat', 20)->nullable()->unique();
                $table->string('status_seleksi', 50)->nullable();
                $table->string('status_validasi_bahasa', 50)->nullable();
                $table->foreign('id_kandidat')->references('id_kandidat')->on('kosakata');
            });
        }

        if (Schema::hasTable('staging_csv')) {
            Schema::table('staging_csv', function (Blueprint $table): void {
                if (! Schema::hasColumn('staging_csv', 'status_seleksi')) {
                    $table->text('status_seleksi')->nullable();
                }
                if (! Schema::hasColumn('staging_csv', 'status_validasi_bahasa')) {
                    $table->text('status_validasi_bahasa')->nullable();
                }
            });
        }
    }
};

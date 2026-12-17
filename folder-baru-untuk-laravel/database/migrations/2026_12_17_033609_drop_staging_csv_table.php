<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('staging_csv');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The schema can be restored, but dropped staging rows cannot be recovered.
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
            $table->text('status_contoh')->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->text('qc_status_detail')->nullable();
        });
    }
};

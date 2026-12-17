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
        Schema::table('kosakata', function (Blueprint $table): void {
            $table->dropColumn(['qc_score', 'qc_status_detail']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kosakata', function (Blueprint $table): void {
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->string('qc_status_detail', 50)->nullable();
        });
    }
};

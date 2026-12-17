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
        Schema::table('kosakata', function (Blueprint $table) {
            $table->string('kelas_kata', 50)->nullable();
            $table->string('tingkat_tutur', 30)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kosakata', function (Blueprint $table) {
            $table->dropColumn(['kelas_kata', 'tingkat_tutur']);
        });
    }
};

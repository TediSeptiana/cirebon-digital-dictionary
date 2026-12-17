<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KamusControllerTest extends TestCase
{
    public function test_index_page_renders_live_carakan_transliteration_tool(): void
    {
        $this->createDictionarySchema();

        $this->get(route('kamus.index'))
            ->assertOk()
            ->assertSee('kamus_logo.png')
            ->assertSee('rel="icon" type="image/png"', false)
            ->assertSee('Alih aksara Cirebon ke Carakan')
            ->assertSee('for="carakan-latin-input"', false)
            ->assertSee('id="carakan-output"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee(
                "script.integrity = 'sha384-D7moYzfjSp5hj6OQaNLiiXATfCf63LRfm4AJZ0WfiKRM4XLzLWvBZMXFyzpme22q';",
                false
            );
    }

    public function test_detail_page_loads_the_pinned_transliteration_script_with_integrity(): void
    {
        $this->createDictionarySchema();
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K001',
            'konsep_indonesia' => 'Makan',
            'lema_cirebon' => 'Mangan',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bagongan',
        ]);

        $this->get(route('kamus.show', 'K001'))
            ->assertOk()
            ->assertDontSee('Skor QC')
            ->assertSee('Kelas kata')
            ->assertSee('Verba')
            ->assertSee('Bagongan')
            ->assertSee(
                "script.integrity = 'sha384-D7moYzfjSp5hj6OQaNLiiXATfCf63LRfm4AJZ0WfiKRM4XLzLWvBZMXFyzpme22q';",
                false
            )
            ->assertSee("script.crossOrigin = 'anonymous';", false)
            ->assertDontSee('unpkg.com/carakanjs@1.2.1', false);
    }

    private function createDictionarySchema(): void
    {
        Schema::create('tema', function (Blueprint $table): void {
            $table->increments('id_tema');
            $table->string('nama_tema', 100);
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
            $table->string('audio_path')->nullable();
            $table->string('kelas_kata', 50)->nullable();
            $table->string('tingkat_tutur', 30)->nullable();
        });

        Schema::create('contoh', function (Blueprint $table): void {
            $table->increments('id_contoh');
            $table->string('id_kandidat', 20)->nullable();
            $table->text('contoh_cirebon')->nullable();
            $table->text('terjemahan_contoh')->nullable();
            $table->string('status_contoh', 50)->nullable();
        });
    }
}

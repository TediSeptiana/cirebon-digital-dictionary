<?php

namespace Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    public function test_random_home_highlights_are_reused_for_ten_minutes(): void
    {
        $this->createHomeSchema();
        DB::table('tema')->insert([
            'id_tema' => 1,
            'nama_tema' => 'Tema',
        ]);

        for ($index = 1; $index <= 10; $index++) {
            DB::table('kosakata')->insert([
                'id_kandidat' => 'K'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'id_tema' => 1,
                'konsep_indonesia' => 'Konsep '.$index,
                'lema_cirebon' => 'Lema '.$index,
                'makna' => 'Makna '.$index,
            ]);
        }

        Cache::flush();
        $randomizedQueryCount = 0;

        DB::listen(static function (QueryExecuted $query) use (&$randomizedQueryCount): void {
            if (str_contains(strtolower($query->sql), 'random()')) {
                $randomizedQueryCount++;
            }
        });

        $this->get(route('home'))->assertOk();
        $this->get(route('home'))->assertOk();

        $this->assertSame(2, $randomizedQueryCount);
    }

    private function createHomeSchema(): void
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
        });
    }
}

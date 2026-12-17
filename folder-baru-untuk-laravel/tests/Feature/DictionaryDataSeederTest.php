<?php

namespace Tests\Feature;

use Database\Seeders\DictionaryDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DictionaryDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_imports_the_dictionary_snapshot(): void
    {
        $this->seed();

        $this->assertDatabaseCount('tema', 12);
        $this->assertDatabaseCount('kosakata', 432);
        $this->assertDatabaseCount('contoh', 433);
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'AHT-001',
            'konsep_indonesia' => 'air',
            'lema_cirebon' => 'banyu',
        ]);
        $this->assertDatabaseHas('contoh', [
            'id_kandidat' => 'KHS-026',
            'contoh_cirebon' => 'si Badri teka -- mancing',
            'terjemahan_contoh' => 'Badri datang mengajak mengail',
        ]);
    }

    public function test_reseeding_refreshes_snapshot_words_without_duplicating_examples(): void
    {
        $this->seed(DictionaryDataSeeder::class);
        DB::table('kosakata')->where('id_kandidat', 'AHT-001')->update([
            'lema_cirebon' => 'nilai-sementara',
        ]);

        $this->seed(DictionaryDataSeeder::class);

        $this->assertDatabaseCount('tema', 12);
        $this->assertDatabaseCount('kosakata', 432);
        $this->assertDatabaseCount('contoh', 433);
        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'AHT-001',
            'lema_cirebon' => 'banyu',
        ]);
    }
}

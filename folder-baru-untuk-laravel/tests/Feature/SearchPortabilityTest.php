<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SearchPortabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->createSearchSchema();
    }

    public function test_public_dictionary_search_is_case_insensitive_on_sqlite(): void
    {
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K001',
            'konsep_indonesia' => 'SANTAP',
            'lema_cirebon' => 'MANGAN',
            'makna' => 'Makan',
            'headword_asal' => 'MANGAN',
        ]);

        $response = $this->get('/pencarian?q=makan');

        $response->assertOk()
            ->assertSee('MANGAN');
    }

    public function test_reverse_dictionary_search_is_case_insensitive_on_sqlite(): void
    {
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K005',
            'konsep_indonesia' => 'SANTAP',
            'lema_cirebon' => 'MANGAN',
            'makna' => 'Makan',
            'headword_asal' => 'ASAL MANGAN',
        ]);

        $response = $this->get('/pencarian?q=asal&arah=crb-to-id');

        $response->assertOk()
            ->assertSee('MANGAN');
    }

    public function test_category_search_is_case_insensitive_on_sqlite(): void
    {
        DB::table('tema')->insert([
            'id_tema' => 1,
            'nama_tema' => 'Alam',
        ]);
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K002',
            'id_tema' => 1,
            'konsep_indonesia' => 'HEWAN',
            'lema_cirebon' => 'MANUK BURUNG',
            'makna' => 'UNGKAS',
        ]);

        $response = $this->get('/kategori?tema=Alam&q=burung');

        $response->assertOk()
            ->assertSee('MANUK');
    }

    public function test_admin_dictionary_search_is_case_insensitive_on_sqlite(): void
    {
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K003',
            'konsep_indonesia' => 'HEWAN',
            'lema_cirebon' => 'MANUK',
            'makna' => 'UNGKAS',
        ]);

        $response = $this->actingAs(new AdminUser, 'admin')
            ->get('/admin/kosakata?q=k003');

        $response->assertOk()
            ->assertSee('K003');
    }

    private function createSearchSchema(): void
    {
        Schema::create('tema', function (Blueprint $table): void {
            $table->unsignedInteger('id_tema')->primary();
            $table->string('nama_tema');
        });

        Schema::create('kosakata', function (Blueprint $table): void {
            $table->string('id_kandidat')->primary();
            $table->unsignedInteger('id_tema')->nullable();
            $table->string('konsep_indonesia')->nullable();
            $table->string('lema_cirebon')->nullable();
            $table->text('makna')->nullable();
            $table->string('headword_asal')->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('qc_score', 5, 2)->nullable();
            $table->text('qc_status_detail')->nullable();
        });

        Schema::create('contoh', function (Blueprint $table): void {
            $table->increments('id_contoh');
            $table->string('id_kandidat');
            $table->string('status_contoh')->nullable();
        });
    }
}

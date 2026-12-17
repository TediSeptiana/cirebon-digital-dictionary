<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KosakataMetadataTest extends TestCase
{
    public function test_admin_can_create_and_edit_vocabulary_class_and_speech_level(): void
    {
        $this->createDictionarySchema();
        $this->actingAs(new AdminUser(['username' => 'admin']), 'admin');

        $this->get(route('admin.kosakata'))
            ->assertOk()
            ->assertSee('name="kelas_kata"', false)
            ->assertSee('name="tingkat_tutur"', false)
            ->assertSee('Bagongan (Basa Padinan / Ngoko)');

        $this->post(route('admin.kosakata.store'), [
            'id_kandidat' => 'K001',
            'id_tema' => 1,
            'konsep_indonesia' => 'Makan',
            'lema_cirebon' => 'Mangan',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bagongan',
            'makna' => 'Menyantap makanan',
        ])->assertRedirect(route('admin.kosakata'));

        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K001',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bagongan',
        ]);

        $this->post(route('admin.kosakata.update'), [
            'id_kandidat' => 'K001',
            'konsep_indonesia' => 'Makan',
            'lema_cirebon' => 'Neda',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bebasan',
            'makna' => 'Menyantap makanan',
        ])->assertRedirect(route('admin.kosakata'));

        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K001',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bebasan',
        ]);

        $this->post(route('admin.kosakata.detail.update'), [
            'id_kandidat' => 'K001',
            'id_tema' => 1,
            'konsep_indonesia' => 'Makan',
            'lema_cirebon' => 'Neda',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bagongan',
            'makna' => 'Menyantap makanan',
            'headword_asal' => null,
            'relation' => null,
            'catatan' => null,
        ])->assertRedirect(route('admin.kosakata.detail', 'K001'));

        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K001',
            'kelas_kata' => 'Verba',
            'tingkat_tutur' => 'Bagongan',
        ]);

        $this->get(route('admin.kosakata.detail', 'K001'))
            ->assertOk()
            ->assertSee('Verba')
            ->assertSee('Bagongan (Basa Padinan / Ngoko)');

        $this->get(route('kamus.show', 'K001'))
            ->assertOk()
            ->assertSee('Kelas kata')
            ->assertSee('Verba')
            ->assertSee('Bagongan');
    }

    public function test_admin_cannot_save_vocabulary_without_a_class_or_with_an_unknown_speech_level(): void
    {
        $this->createDictionarySchema();
        $this->actingAs(new AdminUser(['username' => 'admin']), 'admin');

        $this->from(route('admin.kosakata'))
            ->post(route('admin.kosakata.store'), [
                'id_kandidat' => 'K001',
                'id_tema' => 1,
                'konsep_indonesia' => 'Makan',
                'lema_cirebon' => 'Mangan',
                'tingkat_tutur' => 'Krama',
            ])
            ->assertRedirect(route('admin.kosakata'))
            ->assertSessionHasErrors([
                'kelas_kata' => 'Kelas kata wajib diisi.',
                'tingkat_tutur' => 'Pilih tingkat tutur Bagongan atau Bebasan.',
            ]);

        $this->assertDatabaseMissing('kosakata', ['id_kandidat' => 'K001']);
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

        DB::table('tema')->insert([
            'id_tema' => 1,
            'nama_tema' => 'Kegiatan',
        ]);
    }
}

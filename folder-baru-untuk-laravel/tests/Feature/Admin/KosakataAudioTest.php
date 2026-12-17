<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KosakataAudioTest extends TestCase
{
    public function test_admin_can_upload_audio_and_it_is_playable_on_the_public_word_page(): void
    {
        $this->createDictionarySchema();
        Storage::fake('public');
        $this->actingAs(new AdminUser(['username' => 'admin']), 'admin');

        $this->get(route('admin.kosakata.detail', 'K001'))
            ->assertOk()
            ->assertSee('Tambah Audio')
            ->assertSee('Pilih file audio');

        $response = $this->post(route('admin.kosakata.audio.store', 'K001'), [
            'audio' => UploadedFile::fake()->create('mangan.mp3', 100, 'audio/mpeg'),
        ]);

        $response->assertRedirect(route('admin.kosakata.detail', 'K001'))
            ->assertSessionHas('flash', 'Audio pengucapan berhasil disimpan.');

        $audioPath = DB::table('kosakata')->where('id_kandidat', 'K001')->value('audio_path');
        $this->assertIsString($audioPath);
        Storage::disk('public')->assertExists($audioPath);

        $this->get(route('admin.kosakata.detail', 'K001'))
            ->assertOk()
            ->assertSee('Ganti Audio')
            ->assertSee(Storage::disk('public')->url($audioPath), false);

        $previousAudioPath = $audioPath;
        $this->post(route('admin.kosakata.audio.store', 'K001'), [
            'audio' => UploadedFile::fake()->create('mangan-baru.mp3', 100, 'audio/mpeg'),
        ])->assertRedirect(route('admin.kosakata.detail', 'K001'));

        $audioPath = DB::table('kosakata')->where('id_kandidat', 'K001')->value('audio_path');
        $this->assertNotSame($previousAudioPath, $audioPath);
        Storage::disk('public')->assertMissing($previousAudioPath);
        Storage::disk('public')->assertExists($audioPath);

        $this->get(route('kamus.show', 'K001'))
            ->assertOk()
            ->assertSee('<audio controls', false)
            ->assertSee(Storage::disk('public')->url($audioPath), false);
    }

    public function test_admin_upload_rejects_non_audio_files_without_storing_them(): void
    {
        $this->createDictionarySchema();
        Storage::fake('public');
        $this->actingAs(new AdminUser(['username' => 'admin']), 'admin');

        $this->from(route('admin.kosakata.detail', 'K001'))
            ->post(route('admin.kosakata.audio.store', 'K001'), [
                'audio' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('admin.kosakata.detail', 'K001'))
            ->assertSessionHasErrors([
                'audio' => 'Format audio harus MP3, WAV, OGG, M4A, atau WEBM.',
            ]);

        $this->assertDatabaseHas('kosakata', [
            'id_kandidat' => 'K001',
            'audio_path' => null,
        ]);
        Storage::disk('public')->assertEmpty();
    }

    public function test_guest_is_redirected_before_uploading_audio(): void
    {
        $this->post(route('admin.kosakata.audio.store', 'K001'))
            ->assertRedirect(route('admin.login'));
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
        DB::table('kosakata')->insert([
            'id_kandidat' => 'K001',
            'id_tema' => 1,
            'konsep_indonesia' => 'Makan',
            'lema_cirebon' => 'Mangan',
        ]);
    }
}

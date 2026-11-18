<?php

namespace Tests\Feature\Admin;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    public function test_login_blocks_further_attempts_after_five_failures_for_the_same_username_and_ip(): void
    {
        $this->createAdminSchema();
        Cache::flush();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->from(route('admin.login'))
                ->post(route('admin.login.submit'), [
                    'username' => 'admin',
                    'password' => 'wrong-password',
                ]);

            $response->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors([
                    'username' => 'Username atau password salah.',
                ]);
        }

        $response = $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), [
                'username' => 'admin',
                'password' => 'wrong-password',
            ]);

        $response->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors([
                'username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.',
            ]);
    }

    public function test_successful_login_clears_the_failed_attempt_counter(): void
    {
        $this->createAdminSchema();
        Cache::flush();
        DB::table('admin_users')->insert([
            'username' => 'admin',
            'password_hash' => Hash::make('correct-password'),
        ]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.submit'), [
                    'username' => 'admin',
                    'password' => 'wrong-password',
                ])
                ->assertSessionHasErrors([
                    'username' => 'Username atau password salah.',
                ]);
        }

        $this->post(route('admin.login.submit'), [
            'username' => 'admin',
            'password' => 'correct-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), [
                'username' => 'admin',
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors([
                'username' => 'Username atau password salah.',
            ]);
    }

    private function createAdminSchema(): void
    {
        Schema::create('admin_users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 80)->unique();
            $table->text('password_hash');
            $table->timestampTz('created_at')->useCurrent();
        });
    }
}

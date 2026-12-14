<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_dibatasi_setelah_lima_percobaan_salah(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertStatus(429);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(429);
    }

    public function test_login_benar_dalam_batas_tetap_berhasil(): void
    {
        $user = User::factory()->create(['email' => 'pembaca@example.test']);

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/buku');
    }
}

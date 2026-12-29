<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_berhasil_dengan_role_default_user(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role'],
                'access_token',
                'token_type',
                'expires_in',
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.test',
            'role' => 'user',
        ]);
    }

    public function test_register_mengabaikan_role_creator_dari_request(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'penyusup@example.test',
            'role' => 'user',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'penyusup@example.test',
            'role' => 'creator',
        ]);
    }

    public function test_register_email_duplikat_ditolak(): void
    {
        User::factory()->create(['email' => 'sama@example.test']);

        $this->postJson('/api/auth/register', [
            'name' => 'Akun Kedua',
            'email' => 'sama@example.test',
            'password' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_login_berhasil_mengembalikan_token(): void
    {
        User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'login@example.test')
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);

        $this->assertIsString($response->json('access_token'));
    }

    public function test_login_password_salah_ditolak(): void
    {
        User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'login@example.test',
            'password' => 'password-salah',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_me_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_me_dengan_token_berhasil(): void
    {
        $user = User::factory()->create(['email' => 'me@example.test']);
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'me@example.test')
            ->assertJsonPath('user.role', 'user');
    }

    public function test_token_setelah_logout_tidak_dapat_dipakai_lagi(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionLifetimeTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveUser(): User
    {
        return User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'aktif',
            'is_admin' => false,
        ]);
    }

    public function test_session_lifetime_is_configured_for_one_month(): void
    {
        $this->assertGreaterThanOrEqual(43200, config('session.lifetime'));
        $this->assertFalse(config('session.expire_on_close'));
    }

    public function test_login_records_login_started_at_in_session(): void
    {
        $user = $this->createActiveUser();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas('login_started_at');
    }

    public function test_user_remains_authenticated_before_one_month(): void
    {
        $user = $this->createActiveUser();

        $response = $this->actingAs($user)
            ->withSession([
                'login_started_at' => now()->subDays(29)->timestamp,
            ])
            ->get('/akun');

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_is_logged_out_after_one_month(): void
    {
        $user = $this->createActiveUser();

        $response = $this->actingAs($user)
            ->withSession([
                'login_started_at' => now()->subMonth()->subSecond()->timestamp,
            ])
            ->get('/akun');

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));
    }

    public function test_json_request_returns_401_and_logs_out_after_one_month(): void
    {
        $user = $this->createActiveUser();

        $response = $this->actingAs($user)
            ->withSession([
                'login_started_at' => now()->subMonth()->timestamp,
            ])
            ->getJson('/akun');

        $this->assertGuest();
        $response->assertStatus(401);
    }
}

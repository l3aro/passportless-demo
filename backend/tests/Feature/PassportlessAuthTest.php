<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassportlessAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_authenticates_a_user_through_the_spa_routes(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure([
            'token_type',
            'access_expires_at',
            'refresh_expires_at',
            'session' => ['id', 'name'],
            'csrf_token',
        ]);
        $this->assertPassportlessAuthCookiesQueued($response);
    }

    public function test_it_authenticates_staff_through_the_isolated_guard(): void
    {
        $staff = Staff::factory()->create(['password' => 'password']);

        $response = $this->postJson('/api/auth/admin/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertPassportlessAuthCookiesQueued($response, 'passportless-admin');
    }

    public function test_it_validates_credentials_before_authentication(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => ['invalid'],
            'password' => ['invalid'],
        ])->assertStatus(422);
    }
}

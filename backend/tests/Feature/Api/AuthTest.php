<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_customer(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Pera Perić',
            'email' => 'pera@example.com',
            'password' => 'tajna1234',
            'password_confirmation' => 'tajna1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'pera@example.com')
            ->assertJsonPath('user.role', User::ROLE_CUSTOMER)
            ->assertJsonStructure(['token']);
    }

    public function test_register_ignores_role_from_request(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Hakerko',
            'email' => 'haker@example.com',
            'password' => 'tajna1234',
            'password_confirmation' => 'tajna1234',
            'role' => User::ROLE_ADMIN,
        ])->assertCreated()->assertJsonPath('user.role', User::ROLE_CUSTOMER);
    }

    public function test_register_validates_input(): void
    {
        User::factory()->create(['email' => 'zauzet@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'zauzet@example.com',
            'password' => 'kratka',
            'password_confirmation' => 'drugacija',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        $user = User::factory()->create(['password' => 'tajna1234']);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'tajna1234',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'tajna1234']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'pogresna',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_logout_revokes_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('spa')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_cannot_fetch_profile(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_issues_a_bearer_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'admin@example.com',
            'password' => 'secret-password',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Authenticated.')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'admin@example.com')
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'is_approved', 'email_verified_at', 'roles'],
            ]);

        $this->assertSame(1, PersonalAccessToken::query()->count());
    }

    public function test_unapproved_user_can_login_but_cannot_access_protected_features(): void
    {
        User::factory()->unapproved()->employee()->create([
            'email' => 'pending@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'pending@example.com',
            'password' => 'secret-password',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.is_approved', false)
            ->assertJsonPath('user.roles.0', UserRole::Employee->value);

        $this->withToken($response->json('token'))
            ->getJson('/api/v1/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is pending admin approval.');

        $this->withToken($response->json('token'))
            ->getJson('/api/v1/tasks')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is pending admin approval.');
    }

    public function test_it_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_it_returns_the_authenticated_api_user(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/user');

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_it_revokes_the_current_bearer_token_on_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertNoContent();

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }
}

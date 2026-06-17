<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_roles(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/users', [
            'name' => 'New Manager',
            'email' => 'new.manager@example.com',
            'password' => 'secret-password',
            'roles' => [UserRole::Manager->value],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'New Manager')
            ->assertJsonPath('data.email', 'new.manager@example.com')
            ->assertJsonPath('data.is_approved', true)
            ->assertJsonPath('data.roles.0', UserRole::Manager->value);

        $user = User::query()->where('email', 'new.manager@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertTrue($user->isApproved());
        $this->assertTrue($user->hasRole(UserRole::Manager->value));
    }

    public function test_admin_can_approve_user_as_manager_or_employee(): void
    {
        $admin = User::factory()->admin()->create();
        $pendingUser = User::factory()->unapproved()->employee()->create([
            'email' => 'pending@example.com',
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/users/{$pendingUser->id}/approval", [
            'role' => UserRole::Manager->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'pending@example.com')
            ->assertJsonPath('data.is_approved', true)
            ->assertJsonPath('data.roles.0', UserRole::Manager->value);

        $pendingUser->refresh();

        $this->assertTrue($pendingUser->isApproved());
        $this->assertTrue($pendingUser->hasRole(UserRole::Manager->value));
        $this->assertFalse($pendingUser->hasRole(UserRole::Employee->value));
    }

    public function test_non_admin_cannot_approve_user(): void
    {
        $manager = User::factory()->manager()->create();
        $pendingUser = User::factory()->unapproved()->employee()->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/users/{$pendingUser->id}/approval", [
            'role' => UserRole::Employee->value,
        ])->assertForbidden();
    }

    public function test_admin_can_update_user_and_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create([
            'email' => 'employee@example.com',
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/users/{$user->id}", [
            'name' => 'Promoted User',
            'email' => 'promoted@example.com',
            'password' => 'new-password',
            'roles' => [UserRole::Manager->value],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Promoted User')
            ->assertJsonPath('data.email', 'promoted@example.com')
            ->assertJsonPath('data.roles.0', UserRole::Manager->value);

        $user->refresh();

        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertTrue($user->hasRole(UserRole::Manager->value));
        $this->assertFalse($user->hasRole(UserRole::Employee->value));
    }

    public function test_admin_can_delete_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/users/{$user->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_list_all_non_admin_users(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create([
            'name' => 'Assignable Manager',
        ]);
        $employee = User::factory()->employee()->create([
            'name' => 'Assignable Employee',
        ]);
        $hiddenAdmin = User::factory()->admin()->create([
            'name' => 'Hidden Admin',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users');

        $response
            ->assertOk()
            ->assertJsonFragment(['name' => 'Assignable Manager'])
            ->assertJsonFragment(['name' => 'Assignable Employee'])
            ->assertJsonMissing(['name' => 'Hidden Admin']);

        $this->assertNotContains($admin->id, collect($response->json('data'))->pluck('id'));
        $this->assertNotContains($hiddenAdmin->id, collect($response->json('data'))->pluck('id'));
        $this->assertContains($manager->id, collect($response->json('data'))->pluck('id'));
        $this->assertContains($employee->id, collect($response->json('data'))->pluck('id'));
    }

    public function test_manager_cannot_list_or_view_users(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/users')
            ->assertForbidden();

        $this->getJson("/api/v1/users/{$employee->id}")
            ->assertForbidden();
    }

    public function test_employee_cannot_list_or_create_users(): void
    {
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/users')
            ->assertForbidden();

        $this->postJson('/api/v1/users', [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'secret-password',
            'roles' => [UserRole::Employee->value],
        ])->assertForbidden();
    }

    public function test_user_can_view_and_update_own_name_only(): void
    {
        $employee = User::factory()->employee()->create([
            'name' => 'Original Name',
            'email' => 'employee@example.com',
        ]);

        Sanctum::actingAs($employee);

        $this->getJson("/api/v1/users/{$employee->id}")
            ->assertOk()
            ->assertJsonPath('data.email', 'employee@example.com');

        $this->patchJson("/api/v1/users/{$employee->id}", [
            'name' => 'Updated Name',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name');

        $this->patchJson("/api/v1/users/{$employee->id}", [
            'email' => 'new.employee@example.com',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Updated Name',
            'email' => 'employee@example.com',
        ]);
    }

    public function test_manager_cannot_update_or_delete_other_users(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/users/{$employee->id}", [
            'name' => 'Manager Edited',
        ])->assertForbidden();

        $this->deleteJson("/api/v1/users/{$employee->id}")
            ->assertForbidden();
    }
}

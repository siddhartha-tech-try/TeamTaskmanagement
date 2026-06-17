<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_user_management_page(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User',
        ]);
        $manager = User::factory()->manager()->create([
            'name' => 'Approved Manager',
        ]);
        $pendingUser = User::factory()->unapproved()->employee()->create([
            'name' => 'Pending Employee',
            'email' => 'pending@example.com',
        ]);

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->has('users.data', 2)
                ->where('users.data.0.id', $manager->id)
                ->where('users.data.1.id', $pendingUser->id)
                ->where('users.data.1.is_approved', false)
                ->where('canCreateUsers', true)
                ->where('canManageUsers', true)
            );
    }

    public function test_manager_cannot_open_user_management_page(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_employee_cannot_open_user_management_page(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_admin_can_create_user_from_web_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'Created Manager',
                'email' => 'created.manager@example.com',
                'password' => 'secret-password',
                'roles' => [UserRole::Manager->value],
            ])
            ->assertRedirect(route('users.index'));

        $user = User::query()->where('email', 'created.manager@example.com')->firstOrFail();

        $this->assertTrue($user->isApproved());
        $this->assertTrue($user->hasRole(UserRole::Manager->value));
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_admin_can_approve_pending_user_as_manager_from_web(): void
    {
        $admin = User::factory()->admin()->create();
        $pendingUser = User::factory()->unapproved()->employee()->create();

        $this->actingAs($admin)
            ->patch("/users/{$pendingUser->id}/approval", [
                'role' => UserRole::Manager->value,
            ])
            ->assertRedirect(route('users.index'));

        $pendingUser->refresh();

        $this->assertTrue($pendingUser->isApproved());
        $this->assertTrue($pendingUser->hasRole(UserRole::Manager->value));
        $this->assertFalse($pendingUser->hasRole(UserRole::Employee->value));
    }

    public function test_admin_can_update_user_roles_without_resetting_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create([
            'email' => 'employee@example.com',
            'password' => 'original-password',
        ]);

        $this->actingAs($admin)
            ->patch("/users/{$user->id}", [
                'name' => 'Promoted User',
                'email' => 'promoted@example.com',
                'password' => '',
                'roles' => [UserRole::Manager->value],
            ])
            ->assertRedirect(route('users.index'));

        $user->refresh();

        $this->assertSame('Promoted User', $user->name);
        $this->assertSame('promoted@example.com', $user->email);
        $this->assertTrue($user->hasRole(UserRole::Manager->value));
        $this->assertFalse($user->hasRole(UserRole::Employee->value));
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_admin_can_delete_user_from_web(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();

        $this->actingAs($admin)
            ->delete("/users/{$user->id}")
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_accounts_cannot_be_edited_from_user_management(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get("/users/{$otherAdmin->id}/edit")
            ->assertNotFound();
    }
}

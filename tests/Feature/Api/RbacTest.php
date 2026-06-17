<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_seeder_creates_the_required_roles(): void
    {
        $this->seed(RoleSeeder::class);

        foreach (UserRole::values() as $role) {
            $this->assertDatabaseHas('roles', [
                'name' => $role,
                'guard_name' => UserRole::guardName(),
            ]);
        }
    }

    public function test_admin_user_seeder_creates_an_approved_admin(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', config('task-management.seed_users.admin.email'))->firstOrFail();

        $this->assertTrue($admin->isApproved());
        $this->assertTrue($admin->hasRole(UserRole::Admin->value));
    }

    public function test_user_factory_can_assign_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        $this->assertTrue($admin->hasRole(UserRole::Admin->value));
        $this->assertTrue($manager->hasRole(UserRole::Manager->value));
        $this->assertTrue($employee->hasRole(UserRole::Employee->value));
    }

    public function test_authenticated_user_resource_includes_roles(): void
    {
        $user = User::factory()->manager()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/user');

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0', UserRole::Manager->value);
    }

    public function test_admin_can_list_roles(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->admin()->create();

        $this->withToken($admin->createToken('phpunit')->plainTextToken)
            ->getJson('/api/v1/roles')
            ->assertOk()
            ->assertJsonFragment(['name' => UserRole::Admin->value])
            ->assertJsonFragment(['name' => UserRole::Manager->value])
            ->assertJsonFragment(['name' => UserRole::Employee->value]);
    }

    public function test_non_admin_cannot_list_roles(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->manager()->create();

        $this->withToken($manager->createToken('phpunit')->plainTextToken)
            ->getJson('/api/v1/roles')
            ->assertForbidden();
    }
}

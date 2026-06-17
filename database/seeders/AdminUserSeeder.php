<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's admin user.
     */
    public function run(): void
    {
        $seedUser = config('task-management.seed_users.admin');

        if (! $seedUser) {
            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $seedUser['email']],
            [
                'name' => $seedUser['name'],
                'is_approved' => true,
                'password' => config('task-management.seed_user_password'),
            ],
        );

        Role::findOrCreate(UserRole::Admin->value, UserRole::guardName());
        $user->syncRoles([UserRole::Admin->value]);
    }
}

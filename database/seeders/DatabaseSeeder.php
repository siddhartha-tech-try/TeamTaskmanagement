<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(AdminUserSeeder::class);

        foreach ([UserRole::Manager, UserRole::Employee] as $role) {
            $seedUser = config("task-management.seed_users.{$role->value}");

            if (! $seedUser) {
                continue;
            }

            $user = User::query()->updateOrCreate(
                ['email' => $seedUser['email']],
                [
                    'name' => $seedUser['name'],
                    'is_approved' => true,
                    'password' => config('task-management.seed_user_password'),
                ],
            );

            $user->syncRoles([$role->value]);
        }
    }
}

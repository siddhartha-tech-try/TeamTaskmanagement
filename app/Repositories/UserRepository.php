<?php

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForUser(User $actor, array $filters): LengthAwarePaginator
    {
        $query = User::query()
            ->with('roles')
            ->whereDoesntHave('roles', function ($query): void {
                $query
                    ->where('name', UserRole::Admin->value)
                    ->where('guard_name', UserRole::guardName());
            })
            ->orderBy('name');

        if ($actor->isManager() && ! $actor->isAdmin()) {
            $query
                ->role(UserRole::Employee->value, UserRole::guardName())
                ->where('is_approved', true);
        }

        $query
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->role($role, UserRole::guardName()))
            ->when(array_key_exists('is_approved', $filters), fn ($query) => $query->where('is_approved', $filters['is_approved']))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });

        return $query->paginate((int) ($filters['per_page'] ?? 15));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return User::query()
            ->create($data)
            ->load('roles');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh()->load('roles');
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}

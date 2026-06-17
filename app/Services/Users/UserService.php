<?php

namespace App\Services\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;

class UserService
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(User $actor, array $filters): LengthAwarePaginator
    {
        return $this->users->paginateForUser($actor, $filters);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $roles = $this->resolveRoles(Arr::pull($data, 'roles', [UserRole::Employee->value]));
        $data['is_approved'] = true;

        $user = $this->users->create($data);
        $user->syncRoles($roles);

        return $user->refresh()->load('roles');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        $roles = Arr::pull($data, 'roles', null);

        if (! $actor->isAdmin()) {
            unset($data['email'], $data['password']);
            $roles = null;
        }

        if (($data['password'] ?? null) === null || ($data['password'] ?? null) === '') {
            unset($data['password']);
        }

        $user = $this->users->update($user, $data);

        if ($roles !== null) {
            $roles = $this->resolveRoles($roles);
            $user->syncRoles($roles);
            $user->load('roles');
        }

        return $user;
    }

    public function approve(User $user, UserRole $role): User
    {
        $user = $this->users->update($user, [
            'is_approved' => true,
        ]);

        $user->syncRoles($this->resolveRoles([$role->value]));

        return $user->refresh()->load('roles');
    }

    public function delete(User $user): void
    {
        $user->tokens()->delete();
        $this->users->delete($user);
    }

    /**
     * @param  list<string>  $roles
     */
    private function resolveRoles(array $roles): array
    {
        return array_map(
            static fn (string $role): Role => Role::findOrCreate($role, UserRole::guardName()),
            $roles,
        );
    }
}

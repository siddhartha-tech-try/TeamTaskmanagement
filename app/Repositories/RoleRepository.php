<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class RoleRepository
{
    /**
     * @return Collection<int, Role>
     */
    public function all(): Collection
    {
        return Role::query()
            ->orderBy('name')
            ->get();
    }
}

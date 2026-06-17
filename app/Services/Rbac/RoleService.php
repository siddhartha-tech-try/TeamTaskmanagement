<?php

namespace App\Services\Rbac;

use App\Repositories\RoleRepository;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function __construct(private readonly RoleRepository $roles) {}

    /**
     * @return Collection<int, Role>
     */
    public function listRoles(): Collection
    {
        return $this->roles->all();
    }
}

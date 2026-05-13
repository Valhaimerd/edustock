<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\Role;
use App\Models\User;

class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory.create');
    }

    public function update(User $user, Location $location): bool
    {
        return $user->hasPermission('inventory.update');
    }

    public function delete(User $user, Location $location): bool
    {
        return $user->hasPermission('inventory.delete');
    }

    public function restore(User $user, Location $location): bool
    {
        return $user->hasRole(Role::ADMIN) && $user->hasPermission('inventory.restore');
    }
}

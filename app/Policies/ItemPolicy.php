<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\Role;
use App\Models\User;

class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory.view');
    }

    public function view(User $user, Item $item): bool
    {
        if ($user->hasRole(Role::BORROWER)) {
            return $item->availability_status === Item::AVAILABILITY_AVAILABLE && $item->quantity_available > 0 && ! $item->trashed();
        }

        return $user->hasPermission('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory.create');
    }

    public function update(User $user, Item $item): bool
    {
        return $user->hasPermission('inventory.update');
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->hasPermission('inventory.delete');
    }

    public function restore(User $user, Item $item): bool
    {
        return $user->hasRole(Role::ADMIN) && $user->hasPermission('inventory.restore');
    }

    public function export(User $user): bool
    {
        return $user->hasPermission('inventory.export');
    }
}

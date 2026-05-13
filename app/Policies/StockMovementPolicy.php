<?php

namespace App\Policies;

use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('stock.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('stock.adjust') || $user->hasPermission('stock.create');
    }
}

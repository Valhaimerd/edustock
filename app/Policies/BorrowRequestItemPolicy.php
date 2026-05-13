<?php

namespace App\Policies;

use App\Models\BorrowRequestItem;
use App\Models\Role;
use App\Models\User;

class BorrowRequestItemPolicy
{
    public function view(User $user, BorrowRequestItem $borrowRequestItem): bool
    {
        $borrowRequestItem->loadMissing('borrowRequest');

        if ($user->hasRole(Role::BORROWER)) {
            return $borrowRequestItem->borrowRequest?->borrower_id === $user->id;
        }

        return $user->hasPermission('borrowing.view');
    }

    public function processReturn(User $user, BorrowRequestItem $borrowRequestItem): bool
    {
        $borrowRequestItem->loadMissing('borrowRequest');

        return $user->hasPermission('borrowing.return')
            && ! $user->hasRole(Role::AUDITOR)
            && (bool) $borrowRequestItem->borrowRequest?->isReturnable()
            && $borrowRequestItem->remainingReturnQuantity() > 0;
    }
}

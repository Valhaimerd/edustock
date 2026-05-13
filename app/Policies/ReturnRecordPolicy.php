<?php

namespace App\Policies;

use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\User;

class ReturnRecordPolicy
{
    public function view(User $user, ReturnRecord $returnRecord): bool
    {
        $returnRecord->loadMissing('borrowRequestItem.borrowRequest');

        if ($user->hasRole(Role::BORROWER)) {
            return $returnRecord->borrowRequestItem?->borrowRequest?->borrower_id === $user->id;
        }

        return $user->hasPermission('borrowing.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('borrowing.return') && ! $user->hasRole(Role::AUDITOR);
    }
}

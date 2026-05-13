<?php

namespace App\Policies;

use App\Models\BorrowRequest;
use App\Models\Role;
use App\Models\User;

class BorrowRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('borrowing.view');
    }

    public function view(User $user, BorrowRequest $borrowRequest): bool
    {
        if ($user->hasRole(Role::BORROWER)) {
            return $borrowRequest->borrower_id === $user->id && $user->hasPermission('borrowing.view');
        }

        return $user->hasPermission('borrowing.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('borrowing.request') && $user->status === User::STATUS_ACTIVE;
    }

    public function approve(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->hasPermission('borrowing.approve') && $borrowRequest->status === BorrowRequest::STATUS_PENDING;
    }

    public function reject(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->hasPermission('borrowing.reject') && $borrowRequest->status === BorrowRequest::STATUS_PENDING;
    }

    public function release(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->hasPermission('borrowing.release') && $borrowRequest->isReleasable();
    }

    public function cancel(User $user, BorrowRequest $borrowRequest): bool
    {
        if (! $user->hasPermission('borrowing.cancel')) {
            return false;
        }

        if ($borrowRequest->borrower_id === $user->id) {
            return $borrowRequest->isBorrowerCancellable();
        }

        return ($user->hasRole(Role::ADMIN) || $user->hasRole(Role::INVENTORY_STAFF)) && $borrowRequest->isStaffCancellable();
    }

    public function viewOperational(User $user): bool
    {
        return $user->hasRole(Role::ADMIN) || $user->hasRole(Role::INVENTORY_STAFF) || $user->hasRole(Role::AUDITOR);
    }
}

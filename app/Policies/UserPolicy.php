<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Admins may suspend and restore buyers and sellers, but not themselves
     * or each other, so that the site always keeps an admin.
     */
    public function suspend(User $user, User $account): bool
    {
        return $user->role === UserRole::Admin && $account->role !== UserRole::Admin;
    }
}

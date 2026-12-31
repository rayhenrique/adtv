<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Congregation;
use App\Models\User;

class CongregationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Congregation $congregation): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Congregation $congregation): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Congregation $congregation): bool
    {
        return $user->isAdmin();
    }
}

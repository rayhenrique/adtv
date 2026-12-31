<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DonationAccount;
use App\Models\User;

class DonationAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, DonationAccount $donationAccount): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, DonationAccount $donationAccount): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, DonationAccount $donationAccount): bool
    {
        return $user->isAdmin();
    }
}

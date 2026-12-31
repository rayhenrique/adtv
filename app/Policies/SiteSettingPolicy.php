<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SiteSetting;
use App\Models\User;

class SiteSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, SiteSetting $siteSetting): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ?SiteSetting $siteSetting = null): bool
    {
        return $user->isAdmin();
    }
}

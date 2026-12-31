<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\DonationAccount;
use App\Support\PortalCache;

class DonationAccountObserver
{
    public function saved(DonationAccount $donationAccount): void
    {
        PortalCache::forgetHome();
    }

    public function deleted(DonationAccount $donationAccount): void
    {
        PortalCache::forgetHome();
    }
}

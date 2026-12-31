<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\SiteSetting;
use App\Support\PortalCache;

class SiteSettingObserver
{
    public function saved(SiteSetting $siteSetting): void
    {
        PortalCache::forgetAll();
    }

    public function deleted(SiteSetting $siteSetting): void
    {
        PortalCache::forgetAll();
    }
}

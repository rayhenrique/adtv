<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Banner;
use App\Support\PortalCache;

class BannerObserver
{
    public function saved(Banner $banner): void
    {
        PortalCache::forgetHome();
    }

    public function deleted(Banner $banner): void
    {
        PortalCache::forgetHome();
    }
}

<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Page;
use App\Support\PortalCache;

class PageObserver
{
    public function saved(Page $page): void
    {
        $this->invalidateCache();
    }

    public function deleted(Page $page): void
    {
        $this->invalidateCache();
    }

    private function invalidateCache(): void
    {
        PortalCache::forgetNavigation();
        PortalCache::forgetSitemap();
    }
}

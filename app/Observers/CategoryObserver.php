<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Category;
use App\Support\PortalCache;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        $this->invalidateCache();
    }

    public function deleted(Category $category): void
    {
        $this->invalidateCache();
    }

    private function invalidateCache(): void
    {
        PortalCache::forgetNavigation();
        PortalCache::forgetHome();
        PortalCache::forgetSitemap();
    }
}

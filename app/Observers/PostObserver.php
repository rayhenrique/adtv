<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Post;
use App\Support\PortalCache;

class PostObserver
{
    public function saved(Post $post): void
    {
        $this->invalidateCache();
    }

    public function deleted(Post $post): void
    {
        $this->invalidateCache();
    }

    public function restored(Post $post): void
    {
        $this->invalidateCache();
    }

    public function forceDeleted(Post $post): void
    {
        $this->invalidateCache();
    }

    private function invalidateCache(): void
    {
        PortalCache::forgetHome();
        PortalCache::forgetSitemap();
    }
}

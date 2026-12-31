<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Event;
use App\Support\PortalCache;

class EventObserver
{
    public function saved(Event $event): void
    {
        $this->invalidateCache();
    }

    public function deleted(Event $event): void
    {
        $this->invalidateCache();
    }

    public function restored(Event $event): void
    {
        $this->invalidateCache();
    }

    public function forceDeleted(Event $event): void
    {
        $this->invalidateCache();
    }

    private function invalidateCache(): void
    {
        PortalCache::forgetHome();
        PortalCache::forgetSitemap();
    }
}

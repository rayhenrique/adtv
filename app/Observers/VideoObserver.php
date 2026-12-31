<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Video;
use App\Support\PortalCache;

class VideoObserver
{
    public function saved(Video $video): void
    {
        PortalCache::forgetHome();
    }

    public function deleted(Video $video): void
    {
        PortalCache::forgetHome();
    }
}

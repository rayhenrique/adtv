<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Video;
use App\Support\PortalCache;
use Illuminate\Support\Facades\DB;

class VideoFeatureService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function setFeatured(Video $video, ?User $actor = null): Video
    {
        return DB::transaction(function () use ($video, $actor): Video {
            Video::query()
                ->where('is_featured', true)
                ->whereKeyNot($video->getKey())
                ->update(['is_featured' => false]);

            $video->forceFill([
                'is_featured' => true,
                'is_published' => true,
            ])->save();

            PortalCache::forgetHome();

            if ($actor !== null) {
                $this->auditLogService->record(
                    user: $actor,
                    action: 'video.featured',
                    description: "Definiu o vídeo '{$video->title}' como destaque da TV AD.",
                    auditable: $video,
                );
            }

            return $video->refresh();
        });
    }

    public function extractYoutubeId(string $input): ?string
    {
        $trimmed = trim($input);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $trimmed) === 1) {
            return $trimmed;
        }

        $patterns = [
            '/(?:youtube\.com\/watch\?(?:.*&)?v=)([A-Za-z0-9_-]{11})/i',
            '/(?:youtu\.be\/)([A-Za-z0-9_-]{11})/i',
            '/(?:youtube\.com\/(?:embed|shorts|live)\/)([A-Za-z0-9_-]{11})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $trimmed, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }
}

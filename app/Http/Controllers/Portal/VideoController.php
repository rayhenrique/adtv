<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Video;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function index(): View
    {
        $featuredVideo = Video::query()
            ->forHome()
            ->first();

        $videos = Video::query()
            ->published()
            ->when($featuredVideo !== null, fn ($q) => $q->whereKeyNot($featuredVideo->getKey()))
            ->orderByDesc('published_at')
            ->paginate(12);

        return view('portal.videos.index', [
            'featuredVideo' => $featuredVideo,
            'videos' => $videos,
        ]);
    }

    public function show(Video $video): View
    {
        abort_unless($video->is_published, 404);

        $relatedVideos = Video::query()
            ->published()
            ->whereKeyNot($video->getKey())
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        $latestNews = Post::query()
            ->published()
            ->ofType(PostType::News)
            ->with(['category'])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('portal.videos.show', [
            'video' => $video,
            'relatedVideos' => $relatedVideos,
            'latestNews' => $latestNews,
        ]);
    }
}

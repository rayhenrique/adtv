<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Congregation;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));

        $posts = collect();
        $congregations = collect();
        $events = collect();
        $pages = collect();

        if (mb_strlen($query) >= 2) {
            $like = "%{$query}%";

            $posts = Post::query()
                ->with(['category:id,name,slug'])
                ->published()
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like);
                })
                ->orderByDesc('published_at')
                ->limit(15)
                ->get();

            $congregations = Congregation::query()
                ->active()
                ->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('neighborhood', 'like', $like)
                        ->orWhere('address', 'like', $like);
                })
                ->ordered()
                ->limit(10)
                ->get();

            $events = Event::query()
                ->with(['congregation:id,name,slug'])
                ->published()
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like);
                })
                ->orderByDesc('starts_at')
                ->limit(10)
                ->get();

            $pages = Page::query()
                ->published()
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('subtitle', 'like', $like);
                })
                ->ordered()
                ->limit(10)
                ->get();
        }

        return view('portal.search', [
            'query' => $query,
            'posts' => $posts,
            'congregations' => $congregations,
            'events' => $events,
            'pages' => $pages,
        ]);
    }
}

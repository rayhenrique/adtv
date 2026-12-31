<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Services\VisitTrackerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private readonly VisitTrackerService $visitTracker,
    ) {}

    public function index(Request $request, string $type = 'news'): View
    {
        $postType = PostType::from($type);

        $posts = Post::query()
            ->with(['category:id,name,slug', 'congregation:id,name,slug', 'author:id,name,slug,role_title,photo_path'])
            ->published()
            ->when(
                $postType === PostType::Mission,
                fn ($query) => $query->forMissions(),
                fn ($query) => $query->ofType($postType),
            )
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('portal.posts.index', [
            'postType' => $postType,
            'posts' => $posts,
            'category' => null,
        ]);
    }

    public function byCategory(string $slug): View|RedirectResponse
    {
        if (Str::lower($slug) === 'missoes') {
            return redirect()->route('portal.missions.index', [], 301);
        }

        $category = Category::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $posts = Post::query()
            ->with(['category:id,name,slug', 'congregation:id,name,slug'])
            ->published()
            ->ofType(PostType::News)
            ->where('category_id', $category->getKey())
            ->orderByDesc('published_at')
            ->paginate(12);

        return view('portal.posts.index', [
            'postType' => PostType::News,
            'posts' => $posts,
            'category' => $category,
        ]);
    }

    public function show(Request $request, string $slug, string $type = 'news'): View
    {
        $postType = PostType::from($type);

        $post = Post::query()
            ->with(['category:id,name,slug', 'congregation:id,name,slug', 'author:id,name,slug,role_title,photo_path', 'images'])
            ->published()
            ->when(
                $postType === PostType::Mission,
                fn ($query) => $query->forMissions(),
                fn ($query) => $query->ofType($postType),
            )
            ->where('slug', $slug)
            ->firstOrFail();

        $this->visitTracker->recordPostView($request, $post);

        $relatedPosts = Post::query()
            ->with(['category:id,name,slug'])
            ->published()
            ->when(
                $postType === PostType::Mission,
                fn ($query) => $query->forMissions(),
                fn ($query) => $query->ofType($postType),
            )
            ->whereKeyNot($post->getKey())
            ->when(
                $postType !== PostType::Mission && $post->category_id !== null,
                fn ($q) => $q->where('category_id', $post->category_id),
            )
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('portal.posts.show', [
            'post' => $post,
            'postType' => $postType,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}

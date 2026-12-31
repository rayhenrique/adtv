<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request, string $type = 'news'): View
    {
        $postType = PostType::from($type);

        $posts = Post::query()
            ->with(['category:id,name,slug', 'congregation:id,name,slug', 'author:id,name,slug,role_title,photo_path'])
            ->published()
            ->ofType($postType)
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('portal.posts.index', [
            'postType' => $postType,
            'posts' => $posts,
            'category' => null,
        ]);
    }

    public function byCategory(string $slug): View
    {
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

    public function show(string $slug, string $type = 'news'): View
    {
        $postType = PostType::from($type);

        $post = Post::query()
            ->with(['category:id,name,slug', 'congregation:id,name,slug', 'author:id,name,slug,role_title,photo_path', 'images'])
            ->published()
            ->ofType($postType)
            ->where('slug', $slug)
            ->firstOrFail();

        $post->increment('views_count');

        $relatedPosts = Post::query()
            ->with(['category:id,name,slug'])
            ->published()
            ->ofType($postType)
            ->whereKeyNot($post->getKey())
            ->when($post->category_id !== null, fn ($q) => $q->where('category_id', $post->category_id))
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

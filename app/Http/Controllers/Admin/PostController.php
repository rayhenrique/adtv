<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Post\StorePostRequest;
use App\Http\Requests\Admin\Post\UpdatePostRequest;
use App\Models\Author;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\Post;
use App\Models\User;
use App\Services\PostWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private readonly PostWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Post::class);

        /** @var User $user */
        $user = $request->user();

        $posts = Post::query()
            ->with(['category:id,name', 'congregation:id,name', 'creator:id,name'])
            ->when($user->isCorrespondente(), fn ($q) => $q->where('created_by', $user->getKey()))
            ->when($request->filled('type'), fn ($q) => $q->where('type', (string) $request->query('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.trim((string) $request->query('q')).'%'))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'types' => PostType::cases(),
            'statuses' => PostStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Post::class);

        /** @var User $user */
        $user = $request->user();

        return view('admin.posts.create', [
            'categories' => Category::query()->active()->ordered()->get(),
            'congregations' => Congregation::query()->active()->ordered()->get(),
            'authors' => Author::query()->active()->orderBy('name')->get(),
            'allowedTypes' => $user->canReviewPosts()
                ? PostType::cases()
                : [PostType::News, PostType::Article],
            'defaultCongregationId' => $user->congregation_id,
        ]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $post = $this->workflowService->create(
            actor: $user,
            data: $request->validated(),
            coverImage: $request->file('cover_image'),
            galleryImages: $request->file('gallery_images', []),
        );

        return redirect()
            ->route('admin.posts.edit', $post)
            ->with('status', 'Publicação criada com sucesso.');
    }

    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);

        /** @var User $user */
        $user = $request->user();

        return view('admin.posts.edit', [
            'post' => $post->load('images'),
            'categories' => Category::query()->active()->ordered()->get(),
            'congregations' => Congregation::query()->active()->ordered()->get(),
            'authors' => Author::query()->active()->orderBy('name')->get(),
            'allowedTypes' => $user->canReviewPosts()
                ? PostType::cases()
                : [PostType::News, PostType::Article],
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $removeIds = array_map(
            static fn (mixed $id): int => (int) $id,
            (array) ($validated['remove_image_ids'] ?? []),
        );

        $this->workflowService->update(
            actor: $user,
            post: $post,
            data: $validated,
            coverImage: $request->file('cover_image'),
            galleryImages: $request->file('gallery_images', []),
            removeImageIds: $removeIds,
        );

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Publicação atualizada com sucesso.');
    }

    public function submitForReview(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('submitForReview', $post);

        /** @var User $user */
        $user = $request->user();

        $this->workflowService->submitForReview($user, $post);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Publicação enviada para fila de revisão.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        /** @var User $user */
        $user = $request->user();

        $this->workflowService->delete($user, $post);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Publicação removida com sucesso.');
    }
}

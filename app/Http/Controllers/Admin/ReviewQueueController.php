<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Post\RejectPostRequest;
use App\Models\Post;
use App\Models\User;
use App\Services\PostWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewQueueController extends Controller
{
    public function __construct(
        private readonly PostWorkflowService $workflowService,
    ) {}

    public function index(): View
    {
        Gate::authorize('approve', Post::class);

        $posts = Post::query()
            ->with(['creator:id,name', 'congregation:id,name', 'category:id,name'])
            ->pendingReview()
            ->orderBy('updated_at')
            ->paginate(15);

        return view('admin.review.index', [
            'posts' => $posts,
        ]);
    }

    public function show(Post $post): View
    {
        Gate::authorize('approve', $post);

        return view('admin.review.show', [
            'post' => $post->load(['creator:id,name,email', 'congregation:id,name', 'category:id,name', 'author:id,name', 'images']),
        ]);
    }

    public function approve(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('approve', $post);

        /** @var User $reviewer */
        $reviewer = $request->user();

        $this->workflowService->approve($reviewer, $post);

        return redirect()
            ->route('admin.review.index')
            ->with('status', "Publicação '{$post->title}' aprovada e publicada.");
    }

    public function reject(RejectPostRequest $request, Post $post): RedirectResponse
    {
        /** @var User $reviewer */
        $reviewer = $request->user();

        $this->workflowService->reject($reviewer, $post, (string) $request->string('review_notes'));

        return redirect()
            ->route('admin.review.index')
            ->with('status', "Publicação '{$post->title}' devolvida ao correspondente.");
    }
}

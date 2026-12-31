<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Congregation;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use App\Services\VisitTrackerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly VisitTrackerService $visitTracker,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isCorrespondente()) {
            $myPosts = Post::query()
                ->with(['category:id,name', 'congregation:id,name'])
                ->where('created_by', $user->getKey())
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get();

            $stats = [
                'draft' => Post::query()->where('created_by', $user->getKey())->where('status', PostStatus::Draft)->count(),
                'pending_review' => Post::query()->where('created_by', $user->getKey())->where('status', PostStatus::PendingReview)->count(),
                'rejected' => Post::query()->where('created_by', $user->getKey())->where('status', PostStatus::Rejected)->count(),
                'published' => Post::query()->where('created_by', $user->getKey())->where('status', PostStatus::Published)->count(),
            ];

            return view('admin.dashboard', [
                'user' => $user,
                'stats' => $stats,
                'visitStats' => null,
                'myPosts' => $myPosts,
                'pendingPosts' => collect(),
            ]);
        }

        $stats = [
            'published_posts' => Post::query()->where('status', PostStatus::Published)->count(),
            'pending_review' => Post::query()->where('status', PostStatus::PendingReview)->count(),
            'upcoming_events' => Event::query()->upcoming()->count(),
            'congregations' => Congregation::query()->active()->count(),
            'videos' => Video::query()->published()->count(),
            'unread_messages' => ContactMessage::query()->where('status', ContactMessageStatus::Unread)->count(),
        ];

        $pendingPosts = Post::query()
            ->with(['creator:id,name', 'congregation:id,name', 'category:id,name'])
            ->pendingReview()
            ->orderBy('updated_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'visitStats' => $this->visitTracker->getDashboardSummary(),
            'myPosts' => collect(),
            'pendingPosts' => $pendingPosts,
        ]);
    }
}

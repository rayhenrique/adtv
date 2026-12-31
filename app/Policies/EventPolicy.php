<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function view(User $user, Event $event): bool
    {
        return $user->canReviewPosts();
    }

    public function create(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->canReviewPosts();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->canReviewPosts();
    }
}

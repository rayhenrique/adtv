<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function view(User $user, Video $video): bool
    {
        return $user->canReviewPosts();
    }

    public function create(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function update(User $user, Video $video): bool
    {
        return $user->canReviewPosts();
    }

    public function delete(User $user, Video $video): bool
    {
        return $user->canReviewPosts();
    }

    public function feature(User $user, Video $video): bool
    {
        return $user->canReviewPosts();
    }
}

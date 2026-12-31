<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Post $post): bool
    {
        if ($user->canReviewPosts()) {
            return true;
        }

        return $user->isCorrespondente() && $post->created_by === $user->id;
    }

    public function create(User $user, ?PostType $type = null): bool
    {
        if ($user->canReviewPosts()) {
            return true;
        }

        if (! $user->isCorrespondente()) {
            return false;
        }

        if ($type === null) {
            return true;
        }

        return $type === PostType::News || $type === PostType::Article;
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->canReviewPosts()) {
            return true;
        }

        return $user->isCorrespondente()
            && $post->created_by === $user->id
            && ($post->type === PostType::News || $post->type === PostType::Article)
            && $post->status->isEditableByCorrespondente();
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->canReviewPosts()) {
            return true;
        }

        return $user->isCorrespondente()
            && $post->created_by === $user->id
            && $post->status->isEditableByCorrespondente();
    }

    public function submitForReview(User $user, Post $post): bool
    {
        return $user->isCorrespondente()
            && $post->created_by === $user->id
            && ($post->type === PostType::News || $post->type === PostType::Article)
            && $post->status->isEditableByCorrespondente();
    }

    public function approve(User $user, ?Post $post = null): bool
    {
        return $user->canReviewPosts();
    }

    public function reject(User $user, ?Post $post = null): bool
    {
        return $user->canReviewPosts();
    }

    public function publish(User $user, ?Post $post = null): bool
    {
        return $user->canReviewPosts();
    }

    public function manageGallery(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}

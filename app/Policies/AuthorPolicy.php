<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Author;
use App\Models\User;

class AuthorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function view(User $user, Author $author): bool
    {
        return $user->canReviewPosts();
    }

    public function create(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function update(User $user, Author $author): bool
    {
        return $user->canReviewPosts();
    }

    public function delete(User $user, Author $author): bool
    {
        return $user->canReviewPosts();
    }
}

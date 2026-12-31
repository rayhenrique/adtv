<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function view(User $user, Category $category): bool
    {
        return $user->canReviewPosts();
    }

    public function create(User $user): bool
    {
        return $user->canReviewPosts();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->canReviewPosts();
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->canReviewPosts();
    }
}

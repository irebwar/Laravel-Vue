<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Determine whether the user can view the management post list.
     */
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel();
    }

    /**
     * Determine whether the user can view the post in the management panel.
     */
    public function view(User $user, Post $post): bool
    {
        return $user->canAccessPanel();
    }

    /**
     * Determine whether the user can create posts.
     */
    public function create(User $user): bool
    {
        return $user->canAccessPanel();
    }

    /**
     * Determine whether the user can update the post.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($user->isEditor() && $post->user_id === $user->id);
    }

    /**
     * Determine whether the user can delete the post.
     */
    public function delete(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($user->isEditor() && $post->user_id === $user->id);
    }
}

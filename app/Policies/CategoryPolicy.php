<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->current_workspace_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->belongsToWorkspace($user->current_workspace_id);
    }

    public function update(User $user, Category $category): bool
    {
        return $category->workspace_id === $user->current_workspace_id
            && $user->belongsToWorkspace($category->workspace_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->update($user, $category);
    }
}

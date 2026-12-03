<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->current_workspace_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->belongsToWorkspace($user->current_workspace_id);
    }

    public function delete(User $user, Budget $budget): bool
    {
        return $budget->workspace_id === $user->current_workspace_id
            && $user->belongsToWorkspace($budget->workspace_id);
    }
}

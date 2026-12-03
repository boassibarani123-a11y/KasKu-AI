<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->current_workspace_id !== null;
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->sameWorkspace($user, $transaction);
    }

    public function create(User $user): bool
    {
        return $user->belongsToWorkspace($user->current_workspace_id);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->sameWorkspace($user, $transaction);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->sameWorkspace($user, $transaction);
    }

    private function sameWorkspace(User $user, Transaction $transaction): bool
    {
        return $transaction->workspace_id === $user->current_workspace_id
            && $user->belongsToWorkspace($transaction->workspace_id);
    }
}

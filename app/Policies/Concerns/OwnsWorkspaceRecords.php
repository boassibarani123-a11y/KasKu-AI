<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Aturan bersama: hanya anggota workspace aktif yang boleh membuat/mengubah data milik workspace itu. */
trait OwnsWorkspaceRecords
{
    public function viewAny(User $user): bool
    {
        return $user->current_workspace_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->belongsToWorkspace($user->current_workspace_id);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->owns($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->owns($user, $record);
    }

    protected function owns(User $user, Model $record): bool
    {
        return $record->workspace_id === $user->current_workspace_id
            && $user->belongsToWorkspace($record->workspace_id);
    }
}

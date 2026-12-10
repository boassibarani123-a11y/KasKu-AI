<?php

namespace App\Policies;

use App\Models\User;

/** Kelola akun: hanya admin, dan admin tidak bisa menonaktifkan/menghapus akunnya sendiri dari halaman ini. */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function manage(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }
}

<?php

namespace App\Policies;

use App\Models\User;

/**
 * Kelola akun: hanya pemilik (admin). Akun yang dibuat dari aplikasi selalu pengguna biasa, jadi tidak ada orang lain
 * yang bisa menambah akun. Admin tidak bisa mengubah akunnya sendiri atau admin lain dari halaman ini, dan tidak punya
 * akses ke data (transaksi, anggaran, target) akun mana pun selain miliknya.
 */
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
        return $actor->isAdmin() && $actor->id !== $target->id && ! $target->isAdmin();
    }
}

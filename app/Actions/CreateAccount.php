<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun oleh admin (halaman Kelola akun / perintah artisan). Email langsung dianggap
 * terverifikasi karena dibuat oleh pemilik aplikasi, jadi tidak perlu SMTP untuk mulai memakai.
 */
class CreateAccount
{
    public function handle(string $name, string $email, string $password, bool $admin = false): User
    {
        return DB::transaction(function () use ($name, $email, $password, $admin) {
            $user = User::create([
                'name' => $name,
                'email' => strtolower(trim($email)),
                'password' => Hash::make($password),
            ]);

            $user->forceFill(['email_verified_at' => now(), 'is_admin' => $admin])->save();

            return $user;
        });
    }
}

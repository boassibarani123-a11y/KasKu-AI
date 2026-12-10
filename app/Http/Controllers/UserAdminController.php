<?php

namespace App\Http\Controllers;

use App\Actions\CreateAccount;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Kelola akun pengguna (khusus admin). Admin hanya mengelola AKUN, tidak bisa melihat
 * transaksi pengguna lain: data tetap terisolasi per workspace.
 */
class UserAdminController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users', [
            'users' => User::orderByDesc('is_admin')->orderBy('name')->get(['id', 'name', 'email', 'is_admin', 'disabled_at', 'created_at']),
        ]);
    }

    public function store(StoreUserRequest $request, CreateAccount $create): RedirectResponse
    {
        $data = $request->validated();
        $user = $create->handle($data['name'], $data['email'], $data['password']); // akun dari halaman ini selalu pengguna biasa

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$user->email} dibuat. Berikan email & kata sandinya ke {$user->name}; minta ganti kata sandi di Profil setelah login.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            $user->forceFill(['password' => Hash::make($request->validated('password')), 'remember_token' => null])->save();
            $user->tokens()->delete(); // token API lama tidak berlaku lagi
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('success', "Kata sandi {$user->email} sudah diganti.");
    }

    public function toggle(User $user): RedirectResponse
    {
        $this->authorize('manage', $user);

        $disable = ! $user->isDisabled();
        DB::transaction(function () use ($user, $disable) {
            $user->forceFill(['disabled_at' => $disable ? now() : null])->save();
            if ($disable) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        return back()->with('success', $disable
            ? "Akun {$user->email} dinonaktifkan. Datanya tetap tersimpan."
            : "Akun {$user->email} diaktifkan kembali.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('manage', $user);

        $email = $user->email;
        $user->delete(); // workspace pribadi & seluruh datanya ikut terhapus (cascade)

        return back()->with('success', "Akun {$email} beserta datanya dihapus.");
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiLoginRequest;
use App\Http\Requests\Api\ApiRegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(ApiRegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
        ]);

        event(new Registered($user)); // kirim email verifikasi

        return response()->json([
            'message' => 'Pendaftaran berhasil. Verifikasi email dulu sebelum memakai fitur utama.',
            'token' => $user->createToken($request->validated('device_name') ?? 'api')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->fresh()),
        ], 201);
    }

    public function login(ApiLoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Akun Google tanpa password tidak bisa login lewat API dengan password.
        if (! $user || $user->password === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->isDisabled()) {
            throw ValidationException::withMessages(['email' => 'Akun ini dinonaktifkan. Hubungi admin.']);
        }

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $user->createToken($request->validated('device_name') ?? 'api')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Hanya mencabut token yang sedang dipakai.
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}

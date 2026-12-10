<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pendaftaran publik hanya bila REGISTRATION_OPEN=true; selain itu akun dibuat admin. */
class EnsureRegistrationOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('kasku.registration_open')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pendaftaran ditutup. Minta admin membuatkan akun.'], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('login')->with('status', 'Pendaftaran ditutup. Minta admin membuatkan akun untukmu.');
    }
}

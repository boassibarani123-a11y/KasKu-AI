<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akses penuh jika user punya lisensi seumur hidup ATAU trial masih berlaku.
 * Data tidak pernah dihapus: setelah bayar, akses kembali seperti semula.
 */
class EnsureHasAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasAccess()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Masa trial sudah berakhir. Upgrade ke lisensi seumur hidup untuk melanjutkan.',
                'upgrade_url' => route('upgrade'),
            ], Response::HTTP_PAYMENT_REQUIRED);
        }

        return redirect()->route('upgrade');
    }
}

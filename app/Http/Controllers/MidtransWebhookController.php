<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint HTTP Notification Midtrans. Tanpa sesi/CSRF; keamanan dari verifikasi
 * signature, pencocokan order_code + nominal, dan pemrosesan idempoten.
 */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $payload = $request->json()->all() ?: $request->all();

        try {
            $result = $payments->handleNotification($payload);
        } catch (PaymentException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['status' => $result]);
    }
}

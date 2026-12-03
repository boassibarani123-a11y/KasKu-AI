<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /**
     * Membuat order + Snap token di server; frontend hanya membuka popup Snap.
     */
    public function checkout(Request $request): JsonResponse
    {
        try {
            $order = $this->payments->checkout($request->user());
        } catch (PaymentException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json([
            'order_code' => $order->order_code,
            'snap_token' => $order->snap_token,
            'status_url' => route('payments.show', $order),
        ]);
    }

    /**
     * Halaman status. Status SELALU dibaca dari database (hasil webhook / cek server),
     * tidak pernah dari query string redirect Midtrans.
     */
    public function show(Request $request, Order $order): View
    {
        $this->ensureOwner($request, $order);

        return view('payments.show', ['order' => $order]);
    }

    public function status(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwner($request, $order);

        return response()->json(['status' => $order->status]);
    }

    /**
     * Tombol "Cek status": tanya Midtrans langsung dari server.
     */
    public function refresh(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwner($request, $order);

        $order = $this->payments->refreshFromGateway($order);

        return redirect()->route('payments.show', $order)
            ->with($order->isPending() ? 'error' : 'success', $order->isPending()
                ? 'Pembayaran belum kami terima. Coba cek lagi setelah menyelesaikan pembayaran.'
                : 'Status pembayaran diperbarui.');
    }

    private function ensureOwner(Request $request, Order $order): void
    {
        // Order milik orang lain diperlakukan seperti tidak ada.
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}

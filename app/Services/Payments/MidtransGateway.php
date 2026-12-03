<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien Midtrans minimal (Snap + Get Status) memakai HTTP client Laravel.
 * Semua kunci dibaca dari config/midtrans.php (.env).
 */
class MidtransGateway
{
    public function isConfigured(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    /**
     * @return array{token: string, redirect_url: ?string}
     */
    public function createSnapTransaction(Order $order, User $user): array
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $order->amount,
            ],
            'item_details' => [[
                'id' => 'kasku-lifetime',
                'price' => $order->amount,
                'quantity' => 1,
                'name' => mb_substr(config('billing.product_name'), 0, 50),
            ]],
            // Data minimum yang diperlukan untuk struk pembayaran.
            'customer_details' => [
                'first_name' => mb_substr($user->name, 0, 50),
                'email' => $user->email,
            ],
            'expiry' => ['unit' => 'minutes', 'duration' => config('midtrans.expiry_minutes')],
            'callbacks' => ['finish' => route('payments.show', $order)],
        ];

        try {
            $response = Http::withBasicAuth(config('midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(config('midtrans.timeout'))
                ->post(config('midtrans.snap_url'), $payload)
                ->throw();
        } catch (RequestException $e) {
            Log::warning('Midtrans Snap gagal', ['order' => $order->order_code, 'status' => $e->response?->status()]);
            throw new PaymentException('Gagal menghubungi Midtrans. Coba lagi sebentar.', 502);
        }

        return [
            'token' => (string) $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
        ];
    }

    /**
     * Ambil status transaksi langsung dari Midtrans (server-ke-server).
     * Mengembalikan null jika transaksi belum dibuat di Midtrans.
     */
    public function fetchStatus(string $orderCode): ?array
    {
        $base = config('midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth(config('midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(config('midtrans.timeout'))
                ->get($base.'/v2/'.rawurlencode($orderCode).'/status');
        } catch (\Throwable $e) {
            Log::warning('Midtrans status gagal', ['order' => $orderCode, 'error' => $e->getMessage()]);

            return null;
        }

        $data = $response->json();

        if (! is_array($data) || ($data['status_code'] ?? null) === '404' || ! isset($data['transaction_status'])) {
            return null;
        }

        return $data;
    }

    /**
     * signature_key = SHA512(order_id + status_code + gross_amount + server_key)
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! isset($payload[$key]) || ! is_string($payload[$key])) {
                return false;
            }
        }

        if ($serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        return hash_equals($expected, $payload['signature_key']);
    }
}

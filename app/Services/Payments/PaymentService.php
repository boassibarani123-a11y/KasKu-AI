<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(private MidtransGateway $gateway) {}

    /**
     * Buat order + Snap token, atau pakai ulang order pending yang belum kedaluwarsa.
     */
    public function checkout(User $user): Order
    {
        if ($user->hasLifetime()) {
            throw new PaymentException('Akunmu sudah memiliki akses seumur hidup.', 409);
        }

        if (! $this->gateway->isConfigured()) {
            throw new PaymentException('Pembayaran belum dikonfigurasi. Hubungi admin.', 503);
        }

        $existing = Order::where('user_id', $user->id)
            ->where('status', Order::PENDING)
            ->whereNotNull('snap_token')
            ->where('amount', config('billing.price'))
            ->where('expires_at', '>', now()->addMinutes(5))
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $order = Order::create([
            'user_id' => $user->id,
            'order_code' => Order::generateCode(),
            'amount' => config('billing.price'),
            'currency' => config('billing.currency'),
            'expires_at' => now()->addMinutes(config('midtrans.expiry_minutes')),
        ]);

        $snap = $this->gateway->createSnapTransaction($order, $user);
        $order->forceFill(['snap_token' => $snap['token']])->save();

        return $order;
    }

    /**
     * Proses notifikasi Midtrans (webhook) atau hasil Get Status.
     * Aman dipanggil berkali-kali dengan payload sama (idempoten).
     *
     * @return string paid | updated | unchanged | duplicate | ignored
     */
    public function handleNotification(array $payload): string
    {
        if (! $this->gateway->verifySignature($payload)) {
            Log::warning('Notifikasi Midtrans dengan signature tidak valid', ['order_id' => $payload['order_id'] ?? null]);
            throw PaymentException::invalidSignature();
        }

        return DB::transaction(function () use ($payload) {
            /** @var Order|null $order */
            $order = Order::where('order_code', $payload['order_id'])->lockForUpdate()->first();

            if (! $order) {
                throw PaymentException::orderNotFound();
            }

            $gross = (float) $payload['gross_amount'];
            if (abs($gross - $order->amount) > 0.001 || strtoupper($payload['currency'] ?? 'IDR') !== $order->currency) {
                Log::warning('Nominal notifikasi Midtrans tidak cocok', ['order' => $order->order_code, 'gross' => $payload['gross_amount']]);
                throw PaymentException::amountMismatch();
            }

            // Order lunas bersifat final: notifikasi ganda / status lain diabaikan.
            if ($order->isPaid()) {
                return 'duplicate';
            }

            $newStatus = $this->mapStatus($payload);
            if ($newStatus === null) {
                return 'ignored';
            }

            // Notifikasi datang tidak berurutan: jangan kembalikan order final ke pending.
            if ($newStatus === Order::PENDING && in_array($order->status, [Order::FAILED, Order::EXPIRED], true)) {
                return 'ignored';
            }

            $order->forceFill([
                'status' => $newStatus,
                'midtrans_ref' => $payload['transaction_id'] ?? $order->midtrans_ref,
                'payment_type' => $payload['payment_type'] ?? $order->payment_type,
                'raw_payload' => $payload,
            ]);

            if ($newStatus !== Order::PAID) {
                $changed = $order->isDirty('status');
                $order->save();

                return $changed ? 'updated' : 'unchanged';
            }

            $order->paid_at = now();
            $order->save();

            $user = User::whereKey($order->user_id)->lockForUpdate()->first();
            if ($user && $user->lifetime_at === null) {
                $user->forceFill(['lifetime_at' => now()])->save();
            }

            Log::info('Order lunas, lifetime aktif', ['order' => $order->order_code, 'user' => $order->user_id]);

            return 'paid';
        });
    }

    /**
     * Sinkronkan status dari Midtrans (server-ke-server), mis. saat webhook tidak bisa
     * menjangkau server lokal. Hasilnya tetap melewati verifikasi signature yang sama.
     */
    public function refreshFromGateway(Order $order): Order
    {
        if ($order->isPending() && $this->gateway->isConfigured()) {
            $status = $this->gateway->fetchStatus($order->order_code);

            if ($status !== null) {
                try {
                    $this->handleNotification($status);
                } catch (PaymentException $e) {
                    Log::warning('Sinkronisasi status Midtrans ditolak', ['order' => $order->order_code, 'reason' => $e->getMessage()]);
                }
            }
        }

        return $order->fresh();
    }

    /**
     * Pemetaan status Midtrans ke status order.
     * https://docs.midtrans.com/docs/https-notification-webhooks
     */
    private function mapStatus(array $payload): ?string
    {
        $status = $payload['transaction_status'] ?? null;
        $fraud = $payload['fraud_status'] ?? 'accept';

        return match ($status) {
            'capture' => $fraud === 'accept' ? Order::PAID : ($fraud === 'deny' ? Order::FAILED : Order::PENDING),
            'settlement' => Order::PAID,
            'pending' => Order::PENDING,
            'deny', 'cancel', 'failure' => Order::FAILED,
            'expire' => Order::EXPIRED,
            default => null, // refund, chargeback, authorize: tidak mengubah status di sini
        };
    }
}

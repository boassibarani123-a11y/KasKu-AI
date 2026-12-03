<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Mengirim Web Push TANPA payload: isi notifikasi ditulis service worker, jadi tidak ada data keuangan
 * yang lewat server push pihak ketiga (Google/Mozilla/Apple), dan tidak perlu enkripsi payload.
 */
class PushNotifier
{
    public function enabled(): bool
    {
        return filled(config('kasku.push.public_key')) && filled(config('kasku.push.private_key'));
    }

    /** @return int jumlah perangkat yang berhasil dikirimi */
    public function send(User $user): int
    {
        $subscriptions = PushSubscription::where('user_id', $user->id)->get();
        if (! $this->enabled() || $subscriptions->isEmpty()) {
            return 0;
        }

        try {
            $push = new WebPush(['VAPID' => [
                'subject' => config('kasku.push.subject') ?: 'mailto:admin@example.com',
                'publicKey' => config('kasku.push.public_key'),
                'privateKey' => config('kasku.push.private_key'),
            ]], ['TTL' => 4 * 3600, 'urgency' => 'normal', 'topic' => 'kasku-reminder']);

            foreach ($subscriptions as $sub) {
                $push->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'keys' => ['p256dh' => $sub->public_key, 'auth' => $sub->auth_token],
                ]));
            }

            $sent = 0;
            foreach ($push->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                } elseif ($report->isSubscriptionExpired()) {
                    // Perangkat sudah mencabut izin / berganti endpoint.
                    PushSubscription::where('endpoint_hash', PushSubscription::hashEndpoint($report->getEndpoint()))->delete();
                } else {
                    Log::warning('Web Push gagal', ['reason' => mb_substr($report->getReason(), 0, 200)]);
                }
            }

            return $sent;
        } catch (Throwable $e) {
            Log::warning('Web Push error', ['error' => mb_substr($e->getMessage(), 0, 200)]);

            return 0;
        }
    }
}

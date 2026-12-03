<?php

namespace App\Services\Ai;

use App\Models\AiUsage;
use App\Models\User;

/**
 * Quota harian per user. Slot dipesan (status "queued") SEBELUM job dikirim ke queue,
 * sehingga permintaan beruntun tidak bisa melewati batas.
 */
class AiUsageTracker
{
    public function limit(): int
    {
        return max(0, (int) config('ai.daily_quota'));
    }

    public function usedToday(User $user): int
    {
        return AiUsage::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    public function remaining(User $user): int
    {
        return max(0, $this->limit() - $this->usedToday($user));
    }

    /**
     * @throws AiQuotaExceededException
     */
    public function reserve(User $user, string $action): AiUsage
    {
        if ($this->remaining($user) <= 0) {
            throw new AiQuotaExceededException('Kuota AI harian sudah habis. Kuota direset besok pukul 00.00.');
        }

        return AiUsage::create([
            'workspace_id' => $user->current_workspace_id,
            'user_id' => $user->id,
            'action' => $action,
            'status' => 'queued',
        ]);
    }

    public function complete(?AiUsage $usage, string $status, string $provider, string $model, float $startedAt): void
    {
        $usage?->forceFill([
            'status' => $status,
            'provider' => $provider,
            'model' => mb_substr($model, 0, 80),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ])->save();
    }
}

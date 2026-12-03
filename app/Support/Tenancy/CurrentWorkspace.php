<?php

namespace App\Support\Tenancy;

use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Menentukan workspace aktif untuk request/job saat ini.
 *
 * Urutan: override eksplisit (mis. di queue job) -> workspace aktif milik user yang login.
 */
class CurrentWorkspace
{
    private ?int $override = null;

    public function id(): ?int
    {
        if ($this->override !== null) {
            return $this->override;
        }

        return Auth::user()?->current_workspace_id;
    }

    public function set(?int $workspaceId): void
    {
        $this->override = $workspaceId;
    }

    /**
     * Jalankan callback dalam konteks workspace tertentu (untuk job/console).
     */
    public function runAs(int $workspaceId, Closure $callback): mixed
    {
        $previous = $this->override;
        $this->override = $workspaceId;

        try {
            return $callback();
        } finally {
            $this->override = $previous;
        }
    }
}

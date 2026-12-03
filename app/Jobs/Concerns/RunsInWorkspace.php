<?php

namespace App\Jobs\Concerns;

use App\Support\Tenancy\CurrentWorkspace;
use Closure;

trait RunsInWorkspace
{
    /** Semua query di dalam job dibatasi ke workspace pemilik data. */
    protected function inWorkspace(int $workspaceId, Closure $callback): mixed
    {
        return app(CurrentWorkspace::class)->runAs($workspaceId, $callback);
    }
}

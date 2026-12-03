<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Semua model data milik tenant memakai trait ini:
 * - global scope otomatis membatasi query ke workspace aktif;
 * - workspace_id terisi otomatis saat membuat data.
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function ($model) {
            if (empty($model->workspace_id)) {
                $model->workspace_id = app(CurrentWorkspace::class)->id();
            }

            if (empty($model->workspace_id)) {
                throw new LogicException(static::class.' wajib memiliki workspace_id.');
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}

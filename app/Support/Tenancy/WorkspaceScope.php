<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class WorkspaceScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $workspaceId = app(CurrentWorkspace::class)->id();

        if ($workspaceId !== null) {
            $builder->where($model->qualifyColumn('workspace_id'), $workspaceId);

            return;
        }

        // Tanpa workspace aktif: tutup akses total di konteks HTTP / user login.
        // Hanya console (migrasi, seeder) yang boleh melihat lintas workspace.
        if (Auth::check() || ! app()->runningInConsole()) {
            $builder->whereRaw('1 = 0');
        }
    }
}

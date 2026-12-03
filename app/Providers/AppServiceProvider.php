<?php

namespace App\Providers;

use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped: direset tiap request / tiap job queue.
        $this->app->scoped(CurrentWorkspace::class);
    }

    public function boot(): void
    {
        //
    }
}

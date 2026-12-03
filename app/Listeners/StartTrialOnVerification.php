<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Verified;

class StartTrialOnVerification
{
    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $event->user->startTrial();
        }
    }
}

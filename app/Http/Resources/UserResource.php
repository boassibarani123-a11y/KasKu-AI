<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'workspace_id' => $this->current_workspace_id,
            'access' => [
                'has_access' => $this->hasAccess(),
                'on_trial' => $this->onTrial(),
                'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
                'lifetime' => $this->hasLifetime(),
            ],
        ];
    }
}

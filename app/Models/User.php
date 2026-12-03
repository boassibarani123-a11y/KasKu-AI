<?php

namespace App\Models;

use App\Actions\CreatePersonalWorkspace;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Kolom akses (trial_ends_at, lifetime_at, google_id, current_workspace_id)
     * sengaja TIDAK mass assignable; diubah lewat method khusus / forceFill.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'lifetime_at' => 'datetime',
            'password' => 'hashed',
            'reminder_enabled' => 'boolean',
            'reminder_last_sent_on' => 'date',
        ];
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    protected static function booted(): void
    {
        static::created(function (User $user) {
            if ($user->current_workspace_id === null) {
                app(CreatePersonalWorkspace::class)->handle($user);
            }
        });
    }

    public function currentWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'current_workspace_id');
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')->withPivot('role')->withTimestamps();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function belongsToWorkspace(?int $workspaceId): bool
    {
        return $workspaceId !== null
            && $this->workspaces()->whereKey($workspaceId)->exists();
    }

    /**
     * Mulai trial sekali saja per akun (dipanggil saat email pertama kali terverifikasi).
     */
    public function startTrial(): void
    {
        if ($this->trial_ends_at !== null || $this->lifetime_at !== null) {
            return;
        }

        $this->forceFill([
            'trial_ends_at' => now()->addDays(config('billing.trial_days')),
        ])->save();
    }

    public function hasLifetime(): bool
    {
        return $this->lifetime_at !== null;
    }

    public function onTrial(): bool
    {
        return ! $this->hasLifetime()
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function hasAccess(): bool
    {
        return $this->hasLifetime() || $this->onTrial();
    }
}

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
     * Kolom peran & status (is_admin, disabled_at, google_id, current_workspace_id)
     * sengaja TIDAK mass assignable; diubah lewat forceFill oleh admin/perintah artisan.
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
            'is_admin' => 'boolean',
            'disabled_at' => 'datetime',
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

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /** Akun yang dinonaktifkan admin tidak bisa login; datanya tetap utuh. */
    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }
}

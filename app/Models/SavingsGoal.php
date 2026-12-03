<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SavingsGoal extends Model
{
    use BelongsToWorkspace;

    public const ICONS = [
        'savings' => 'Tabungan', 'laptop_mac' => 'Gadget', 'flight' => 'Liburan', 'school' => 'Pendidikan',
        'two_wheeler' => 'Kendaraan', 'home' => 'Rumah', 'favorite' => 'Pernikahan', 'health_and_safety' => 'Dana darurat',
    ];

    protected $fillable = ['workspace_id', 'name', 'icon', 'target_amount', 'deadline', 'achieved_at'];

    protected function casts(): array
    {
        return ['target_amount' => 'integer', 'deadline' => 'date', 'achieved_at' => 'datetime'];
    }

    protected function deadline(): Attribute
    {
        return Attribute::make(set: fn ($v) => $v === null || $v === '' ? null : Carbon::parse($v)->toDateString());
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(GoalDeposit::class);
    }

    /** Memakai deposits_sum_amount dari withSum bila tersedia. */
    public function savedAmount(): int
    {
        return (int) ($this->deposits_sum_amount ?? $this->deposits()->sum('amount'));
    }

    public function percent(): int
    {
        return $this->target_amount > 0 ? (int) min(100, floor($this->savedAmount() / $this->target_amount * 100)) : 0;
    }

    public function remaining(): int
    {
        return max(0, $this->target_amount - $this->savedAmount());
    }

    /** Setoran per bulan yang dibutuhkan agar tercapai sebelum tenggat (null bila tanpa tenggat/sudah tercapai). */
    public function monthlyNeeded(): ?int
    {
        if (! $this->deadline || $this->remaining() === 0) {
            return null;
        }

        $months = max(1, (int) ceil(round(now()->startOfDay()->floatDiffInMonths($this->deadline, false), 2)));

        return (int) ceil($this->remaining() / $months);
    }
}

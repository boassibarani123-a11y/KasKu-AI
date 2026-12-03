<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use BelongsToWorkspace, HasFactory;

    public const ICONS = [
        'payments' => 'Tunai',
        'account_balance' => 'Bank',
        'account_balance_wallet' => 'Dompet',
        'smartphone' => 'E-wallet',
        'credit_card' => 'Kartu',
        'savings' => 'Tabungan',
    ];

    protected $fillable = ['workspace_id', 'name', 'icon', 'opening_balance'];

    protected function casts(): array
    {
        return ['opening_balance' => 'integer'];
    }

    public function transfersOut(): HasMany
    {
        return $this->hasMany(WalletTransfer::class, 'from_wallet_id');
    }

    public function transfersIn(): HasMany
    {
        return $this->hasMany(WalletTransfer::class, 'to_wallet_id');
    }

    /**
     * Saran nama dompet untuk form: dompet terdaftar di workspace aktif lebih dulu, lalu saran bawaan.
     *
     * @return list<string>
     */
    public static function suggestions(): array
    {
        return collect(static::orderBy('name')->pluck('name'))
            ->merge(config('kasku.wallets'))
            ->unique(fn ($n) => mb_strtolower($n))
            ->values()
            ->all();
    }
}

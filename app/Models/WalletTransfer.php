<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Pindah uang antar-dompet: bukan pemasukan/pengeluaran, jadi tidak memengaruhi laporan. */
class WalletTransfer extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'user_id', 'from_wallet_id', 'to_wallet_id', 'amount', 'transfer_date', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'transfer_date' => 'date'];
    }

    protected function transferDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => $value === null || $value === '' ? null : Carbon::parse($value)->toDateString());
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }
}

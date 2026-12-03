<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    /** Status, referensi, dan payload hanya diubah oleh PaymentService. */
    protected $fillable = ['user_id', 'order_code', 'amount', 'currency', 'expires_at'];

    protected $hidden = ['raw_payload', 'snap_token'];

    protected $attributes = ['status' => self::PENDING, 'currency' => 'IDR'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'KSK-'.now()->format('ymd').'-'.Str::upper(Str::random(10));
        } while (static::where('order_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }
}

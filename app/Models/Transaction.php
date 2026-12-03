<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Transaction extends Model
{
    use BelongsToWorkspace, HasFactory;

    public const TYPES = ['income', 'expense'];

    public const SOURCES = ['manual', 'import', 'scan', 'ai', 'recurring'];

    protected $attributes = [
        'source' => 'manual',
        'wallet' => 'Tunai',
    ];

    protected $fillable = [
        'workspace_id', 'user_id', 'category_id', 'categorized_by', 'type', 'amount',
        'transaction_date', 'wallet', 'note', 'source', 'client_ref',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_date' => 'date',
        ];
    }

    /**
     * Simpan selalu sebagai "Y-m-d" (bukan datetime) agar perbandingan rentang tanggal konsisten
     * di MySQL maupun SQLite.
     */
    protected function transactionDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => $value === null || $value === '' ? null : Carbon::parse($value)->toDateString());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Filter dipakai bersama oleh halaman web dan API.
     *
     * @param  array{q?: ?string, type?: ?string, category_id?: mixed, from?: ?string, to?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function (Builder $q) use ($filters) {
                $term = '%'.addcslashes(trim($filters['q']), '%_\\').'%';
                $q->where(function (Builder $w) use ($term) {
                    $w->where('note', 'like', $term)
                        ->orWhere('wallet', 'like', $term)
                        ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $term));
                });
            })
            ->when(in_array($filters['type'] ?? null, self::TYPES, true), fn (Builder $q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['category_id']), fn (Builder $q) => $q->where('category_id', (int) $filters['category_id']))
            ->when(! empty($filters['from']), fn (Builder $q) => $q->whereDate('transaction_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $q) => $q->whereDate('transaction_date', '<=', $filters['to']));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('transaction_date')->orderByDesc('id');
    }

    public function signedAmount(): int
    {
        return $this->type === 'income' ? $this->amount : -$this->amount;
    }
}

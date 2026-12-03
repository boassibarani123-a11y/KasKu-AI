<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'user_id', 'role', 'content', 'status'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /**
     * Draf transaksi (jika ada) beserta tautan formulir yang sudah terisi. Tidak pernah disimpan otomatis.
     *
     * @return array<string, mixed>|null
     */
    public function draft(): ?array
    {
        $draft = $this->meta['draft'] ?? null;
        if (! is_array($draft)) {
            return null;
        }

        $query = array_filter([
            'type' => $draft['type'] ?? null,
            'amount' => $draft['amount'] ?? null,
            'note' => $draft['note'] ?? null,
            'category_id' => $draft['category_id'] ?? null,
            'transaction_date' => $draft['transaction_date'] ?? null,
            'wallet' => $draft['wallet'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return $draft + ['url' => route('transactions.create', $query)];
    }
}

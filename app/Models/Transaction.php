<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use BelongsToWorkspace, HasFactory;

    public const TYPES = ['income', 'expense'];

    public const SOURCES = ['manual', 'import', 'scan', 'ai'];

    protected $attributes = [
        'source' => 'manual',
        'wallet' => 'Tunai',
    ];

    protected $fillable = [
        'workspace_id', 'user_id', 'category_id', 'type', 'amount',
        'transaction_date', 'wallet', 'note', 'source',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

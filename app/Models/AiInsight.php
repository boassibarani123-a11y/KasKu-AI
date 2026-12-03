<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class AiInsight extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'month', 'content', 'source'];

    protected function casts(): array
    {
        return ['month' => 'date', 'content' => 'array'];
    }
}

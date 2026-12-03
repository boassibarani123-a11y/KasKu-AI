<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class AiUsage extends Model
{
    use BelongsToWorkspace;

    protected $table = 'ai_usage';

    protected $fillable = ['workspace_id', 'user_id', 'action', 'status', 'provider', 'model', 'duration_ms'];
}

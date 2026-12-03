<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryCorrection extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'type', 'description_key', 'category_id', 'hits'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

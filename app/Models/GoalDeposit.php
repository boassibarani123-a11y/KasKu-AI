<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class GoalDeposit extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['workspace_id', 'savings_goal_id', 'user_id', 'amount', 'deposited_on', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'deposited_on' => 'date'];
    }

    protected function depositedOn(): Attribute
    {
        return Attribute::make(set: fn ($v) => Carbon::parse($v)->toDateString());
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'savings_goal_id');
    }
}

<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BudgetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => fn () => User::factory()->create()->current_workspace_id,
            'category_id' => fn (array $a) => Category::withoutGlobalScopes()
                ->where('workspace_id', $a['workspace_id'])->where('type', 'expense')->inRandomOrder()->value('id'),
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => fake()->numberBetween(2, 20) * 100_000,
        ];
    }
}

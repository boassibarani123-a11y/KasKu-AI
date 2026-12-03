<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Selalu terisi: default ke workspace milik user baru.
            'workspace_id' => fn () => User::factory()->create()->current_workspace_id,
            'name' => ucfirst(fake()->unique()->word()),
            'type' => fake()->randomElement(['income', 'expense']),
            'icon' => 'category',
            'color' => fake()->hexColor(),
            'is_default' => false,
        ];
    }
}

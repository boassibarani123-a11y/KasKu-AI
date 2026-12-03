<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Setiap user yang dibuat otomatis mendapat workspace pribadi + kategori default
 * (lihat User::booted -> CreatePersonalWorkspace).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'trial_ends_at' => now()->addDays(3),
            'lifetime_at' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
            'trial_ends_at' => null,
        ]);
    }

    public function trialExpired(): static
    {
        return $this->state(fn () => ['trial_ends_at' => now()->subMinute()]);
    }

    public function lifetime(): static
    {
        return $this->state(fn () => ['lifetime_at' => now()]);
    }

    public function google(): static
    {
        return $this->state(fn () => [
            'google_id' => (string) fake()->numerify('1##################'),
            'password' => null,
        ]);
    }
}

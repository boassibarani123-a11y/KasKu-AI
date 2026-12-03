<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(['income', 'expense', 'expense', 'expense']);

        return [
            'user_id' => User::factory(),
            // workspace_id selalu terisi: ikut workspace aktif milik user pencatat.
            'workspace_id' => fn (array $attr) => User::find($attr['user_id'])->current_workspace_id,
            'type' => $type,
            'category_id' => fn (array $attr) => Category::withoutGlobalScopes()
                ->where('workspace_id', $attr['workspace_id'])
                ->where('type', $attr['type'])
                ->inRandomOrder()
                ->value('id'),
            'amount' => $type === 'income'
                ? fake()->numberBetween(50, 800) * 10_000
                : fake()->numberBetween(5, 300) * 1_000,
            'transaction_date' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'wallet' => fake()->randomElement(config('kasku.wallets')),
            'note' => fn (array $attr) => fake()->randomElement($attr['type'] === 'income'
                ? ['Uang saku dari ortu', 'Honor freelance desain', 'Gaji part-time', 'Hadiah ulang tahun']
                : ['Makan siang warteg', 'Gojek ke kampus', 'Kopi susu', 'Pulsa & kuota', 'Belanja bulanan',
                    'Nonton bioskop', 'Fotokopi tugas', 'Bayar kos', 'Token listrik', 'Indomaret']),
            'source' => 'manual',
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
            'workspace_id' => $user->current_workspace_id,
        ]);
    }
}

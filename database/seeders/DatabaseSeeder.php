<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo berlisensi seumur hidup (untuk penilaian & uji API).
        $demo = User::factory()->lifetime()->create([
            'name' => 'Demo KasKu',
            'email' => 'demo@kasku.test',
        ]);

        Transaction::factory()->count(60)->forUser($demo)->create();

        // Akun trial aktif dan trial habis, untuk menguji EnsureHasAccess.
        $trial = User::factory()->create(['name' => 'Trial Aktif', 'email' => 'trial@kasku.test']);
        Transaction::factory()->count(10)->forUser($trial)->create();

        $expired = User::factory()->trialExpired()->create(['name' => 'Trial Habis', 'email' => 'expired@kasku.test']);
        Transaction::factory()->count(5)->forUser($expired)->create();
    }
}

<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk pengembangan & penilaian. Jangan dijalankan di server sungguhan
 * (kata sandinya "password"); di sana buat akun admin dengan `php artisan kasku:user`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin: bisa membuat akun untuk orang lain di Lainnya -> Kelola akun.
        $demo = User::factory()->admin()->create([
            'name' => 'Demo KasKu',
            'email' => 'demo@kasku.test',
        ]);
        Transaction::factory()->count(60)->forUser($demo)->create();

        // Pengguna biasa (contoh akun yang dibuatkan admin untuk orang lain).
        $teman = User::factory()->create(['name' => 'Teman KasKu', 'email' => 'teman@kasku.test']);
        Transaction::factory()->count(10)->forUser($teman)->create();
    }
}

<?php

use App\Actions\CreateAccount;
use App\Models\ReceiptScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Push\PushNotifier;
use App\Services\Push\VapidKeys;
use App\Services\RecurringRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| Perintah pemeliharaan. Jalankan scheduler di server: * * * * * php artisan schedule:run
*/

Artisan::command('kasku:user {email : Email akun} {--name= : Nama tampilan} {--admin : Jadikan admin} {--password= : Kata sandi (kosongkan untuk diketik tersembunyi)}', function (CreateAccount $create) {
    // Membuat akun (atau mengganti kata sandi akun yang sudah ada). Pendaftaran publik ditutup,
    // jadi akun admin pertama dibuat lewat perintah ini.
    $email = strtolower(trim($this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Email tidak valid.');

        return 1;
    }

    $password = $this->option('password') ?: $this->secret('Kata sandi (min. 8 karakter)');
    if (! is_string($password) || mb_strlen($password) < 8) {
        $this->error('Kata sandi minimal 8 karakter.');

        return 1;
    }

    $user = User::where('email', $email)->first();
    if ($user) {
        $user->forceFill([
            'password' => Hash::make($password),
            'is_admin' => $this->option('admin') ? true : $user->is_admin,
            'disabled_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
        $this->info("Akun {$email} diperbarui".($user->is_admin ? ' (admin).' : '.'));

        return 0;
    }

    $user = $create->handle($this->option('name') ?: Str::before($email, '@'), $email, $password, (bool) $this->option('admin'));
    $this->info("Akun {$email} dibuat".($user->is_admin ? ' sebagai admin.' : '.'));

    return 0;
})->purpose('Buat akun baru atau ganti kata sandi akun (pendaftaran publik ditutup)');

Artisan::command('scans:prune {--hours=24}', function () {
    // Foto struk yang tidak pernah disimpan sebagai transaksi dihapus (privasi).
    $count = 0;
    ReceiptScan::withoutGlobalScopes()
        ->whereNull('transaction_id')
        ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
        ->chunkById(200, function ($scans) use (&$count) {
            foreach ($scans as $scan) {
                if ($scan->image_path) {
                    Storage::disk('local')->delete($scan->image_path);
                }
                $scan->delete();
                $count++;
            }
        });

    $this->info("{$count} scan struk yang tidak dipakai dihapus.");
})->purpose('Hapus scan struk lama yang tidak disimpan');

Artisan::command('imports:prune {--hours=24}', function () {
    // File CSV sementara yang ditinggalkan di tengah proses impor.
    $disk = Storage::disk('local');
    $limit = now()->subHours((int) $this->option('hours'))->getTimestamp();
    $deleted = 0;
    foreach ($disk->allFiles('imports') as $file) {
        if ($disk->lastModified($file) < $limit) {
            $disk->delete($file);
            $deleted++;
        }
    }

    $this->info("{$deleted} file impor sementara dihapus.");
})->purpose('Hapus file CSV impor sementara yang terbengkalai');

Artisan::command('recurring:run', function (RecurringRunner $runner) {
    // Catat transaksi rutin yang jatuh tempo (idempotent, aman dijalankan berulang).
    $this->info($runner->runDue().' transaksi rutin dicatat.');
})->purpose('Catat transaksi rutin yang sudah jatuh tempo');

Artisan::command('kasku:vapid', function () {
    // Pasangan kunci untuk Web Push. Simpan di .env; JANGAN diganti setelah ada pengguna berlangganan.
    $keys = VapidKeys::generate();
    $this->line('Salin ke .env:');
    $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
})->purpose('Buat kunci VAPID untuk notifikasi pengingat');

Artisan::command('reminders:send', function (PushNotifier $notifier) {
    // Pengingat harian: hanya untuk user yang mengaktifkan, sudah lewat jamnya, belum dikirimi hari ini,
    // dan belum mencatat transaksi apa pun hari ini.
    if (! $notifier->enabled()) {
        $this->warn('VAPID belum diatur; pengingat dilewati.');

        return;
    }

    $now = now();
    $sent = 0;
    User::where('reminder_enabled', true)
        ->where('reminder_time', '<=', $now->format('H:i'))
        ->where(fn ($q) => $q->whereNull('reminder_last_sent_on')->orWhereDate('reminder_last_sent_on', '<', $now->toDateString()))
        ->whereHas('pushSubscriptions')
        ->chunkById(200, function ($users) use ($notifier, $now, &$sent) {
            foreach ($users as $user) {
                $logged = Transaction::withoutGlobalScopes()->where('user_id', $user->id)
                    ->whereDate('transaction_date', $now->toDateString())->exists();

                if (! $logged && $notifier->send($user) > 0) {
                    $sent++;
                }
                $user->forceFill(['reminder_last_sent_on' => $now->toDateString()])->saveQuietly();
            }
        });

    $this->info("{$sent} pengingat dikirim.");
})->purpose('Kirim notifikasi pengingat mencatat transaksi');

Schedule::command('reminders:send')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('recurring:run')->hourly()->withoutOverlapping();
Schedule::command('scans:prune')->hourly()->withoutOverlapping();
Schedule::command('imports:prune')->hourly()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();

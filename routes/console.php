<?php

use App\Models\Order;
use App\Models\ReceiptScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Push\PushNotifier;
use App\Services\Push\VapidKeys;
use App\Services\RecurringRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

/*
| Perintah pemeliharaan. Jalankan scheduler di server: * * * * * php artisan schedule:run
*/

Artisan::command('orders:expire-stale {--grace=30 : Menit toleransi setelah expires_at}', function () {
    // Order pending yang lewat batas waktu Snap ditandai expired. Jika Midtrans ternyata mengirim
    // settlement belakangan, webhook tetap bisa mengubahnya menjadi paid (expired -> paid diizinkan).
    $count = Order::where('status', Order::PENDING)
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now()->subMinutes((int) $this->option('grace')))
        ->update(['status' => Order::EXPIRED, 'updated_at' => now()]);

    $this->info("{$count} order pending ditandai expired.");
})->purpose('Tandai order pending yang kedaluwarsa sebagai expired');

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
Schedule::command('orders:expire-stale')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('scans:prune')->hourly()->withoutOverlapping();
Schedule::command('imports:prune')->hourly()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();

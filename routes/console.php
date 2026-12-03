<?php

use App\Models\Order;
use App\Models\ReceiptScan;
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

Schedule::command('orders:expire-stale')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('scans:prune')->hourly()->withoutOverlapping();
Schedule::command('imports:prune')->hourly()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();

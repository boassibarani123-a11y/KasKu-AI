<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\ReceiptScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Import\CsvReader;
use App\Services\Import\CsvTransactionSource;
use App\Services\Import\ValueParser;
use App\Services\MonthlyReport;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

function csvUpload(string $content, string $name = 'mutasi.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

/** Unggah CSV lalu kembalikan token impor dari URL redirect. */
function uploadCsv($test, string $content): string
{
    $response = $test->post('/imports', ['file' => csvUpload($content)]);
    $response->assertRedirect();

    return basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
}

beforeEach(fn () => Storage::fake('local'));

/* ---------- Parser ---------- */

test('parser nominal memahami format rupiah, desimal, dan penanda DB/CR', function (string $raw, ?int $amount, ?int $sign) {
    $parsed = ValueParser::amount($raw);
    expect($parsed['amount'] ?? null)->toBe($amount)->and($parsed['sign'] ?? null)->toBe($sign);
})->with([
    ['1.250.000', 1250000, null],
    ['1.250.000,00', 1250000, null],
    ['1,250,000.00', 1250000, null],
    ['25.000', 25000, null],
    ['47500.00', 47500, null],
    ['-18.500', 18500, -1],
    ['(25.000)', 25000, -1],
    ['50,000.00 DB', 50000, -1],
    ['Rp 12.000 CR', 12000, 1],
    ['0', null, null],
    ['abc', null, null],
]);

test('parser tanggal memprioritaskan format Indonesia', function (string $raw, ?string $expected) {
    expect(ValueParser::date($raw, 2026))->toBe($expected);
})->with([
    ['01/12/2026', '2026-12-01'],
    ['2026-12-01', '2026-12-01'],
    ['1-12-26', '2026-12-01'],
    ['01/12', '2026-12-01'],
    ['3 Des 2026', '2026-12-03'],
    ['2026-12-01 13:45:00', '2026-12-01'],
    ['31/02/2026', null],
    ['PEND', null],
]);

test('CSV dengan baris info rekening, titik koma, dan BOM tetap terbaca', function () {
    $csv = CsvReader::fromPath(tap(tempnam(sys_get_temp_dir(), 'csv'), fn ($p) => file_put_contents($p,
        "\xEF\xBB\xBFNo. rekening : 1234\nNama : Raka\n\nTanggal;Keterangan;Cabang;Jumlah\n01/12/2026;TRSF E-BANKING;0000;50.000 DB\n02/12/2026;GAJI;0000;3.000.000 CR\n"
    )));

    expect($csv->delimiter)->toBe(';')
        ->and($csv->header)->toBe(['Tanggal', 'Keterangan', 'Cabang', 'Jumlah'])
        ->and($csv->rows)->toHaveCount(2);

    $mapping = CsvTransactionSource::guessMapping($csv->header);
    expect($mapping['date'])->toBe(0)->and($mapping['description'])->toBe(1)->and($mapping['amount'])->toBe(3);

    $rows = (new CsvTransactionSource($csv, $mapping))->rows();
    expect($rows[0]->type)->toBe('expense')->and($rows[0]->amount)->toBe(50000)
        ->and($rows[1]->type)->toBe('income')->and($rows[1]->amount)->toBe(3000000);
});

/* ---------- Alur impor ---------- */

test('impor CSV: pratinjau menandai duplikat, lalu hanya baris terpilih yang disimpan', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create([
        'type' => 'expense', 'amount' => 47500, 'transaction_date' => '2026-12-01', 'note' => 'Indomaret Kemang',
    ]);
    $this->actingAs($user);

    $token = uploadCsv($this, "Tanggal,Keterangan,Nominal\n2026-12-01,Indomaret Kemang,-47500\n2026-12-02,Gojek ke kampus,-18000\n2026-12-03,Gaji part time,600000\nbukan tanggal,Rusak,1000\n");

    $this->get(route('imports.show', $token))
        ->assertOk()
        ->assertSee('1 transaksi terdeteksi duplikat')
        ->assertSee('2 baru')
        ->assertSee('Tanggal tidak terbaca');

    $this->post(route('imports.confirm', $token), [
        'date' => 0, 'description' => 1, 'amount' => 2, 'positive_as' => 'income',
        'selected' => [1, 2], 'wallet' => 'BCA',
    ])->assertRedirect(route('transactions.index'))->assertSessionHas('success', '2 transaksi berhasil diimpor, 2 baris dilewati.');

    $imported = Transaction::withoutGlobalScopes()->where('source', 'import')->orderBy('transaction_date')->get();
    expect($imported)->toHaveCount(2)
        ->and($imported[0]->note)->toBe('Gojek ke kampus')
        ->and($imported[0]->type)->toBe('expense')
        ->and($imported[0]->wallet)->toBe('BCA')
        ->and($imported[0]->user_id)->toBe($user->id)
        ->and($imported[0]->category?->name)->toBe('Transportasi')
        ->and($imported[1]->type)->toBe('income')
        ->and($imported[1]->category?->name)->toBe('Gaji');

    // File sementara dihapus dan token tidak bisa dipakai ulang.
    expect(Storage::disk('local')->allFiles('imports'))->toBeEmpty();
    $this->get(route('imports.show', $token))->assertNotFound();
});

test('impor dengan kolom debet dan kredit terpisah', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $token = uploadCsv($this, "Tanggal,Uraian,Debet,Kredit\n05/12/2026,Bayar listrik PLN,150.000,\n06/12/2026,Kiriman ortu,,1.000.000\n");
    $this->get(route('imports.show', $token))->assertOk()->assertSee('split: true', false);

    $this->post(route('imports.confirm', $token), ['date' => 0, 'description' => 1, 'debit' => 2, 'credit' => 3, 'selected' => [0, 1], 'wallet' => 'Mandiri'])
        ->assertRedirect(route('transactions.index'));

    expect(Transaction::withoutGlobalScopes()->where('type', 'expense')->sole()->amount)->toBe(150000)
        ->and(Transaction::withoutGlobalScopes()->where('type', 'income')->sole()->amount)->toBe(1000000);
});

test('impor ulang file yang sama terdeteksi duplikat semua', function () {
    $this->actingAs(User::factory()->create());
    $content = "Tanggal,Keterangan,Nominal\n2026-12-02,Kopi Kenangan,-25000\n";

    $token = uploadCsv($this, $content);
    $this->post(route('imports.confirm', $token), ['date' => 0, 'description' => 1, 'amount' => 2, 'selected' => [0], 'wallet' => 'Tunai']);

    $token = uploadCsv($this, $content);
    $this->get(route('imports.show', $token))->assertSee('1 transaksi terdeteksi duplikat')->assertSee('0 baru');
});

test('upload impor menolak file bukan CSV, kosong, dan terlalu besar', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/imports', ['file' => UploadedFile::fake()->image('foto.png')])->assertSessionHasErrors('file');
    $this->post('/imports', ['file' => csvUpload('')])->assertSessionHasErrors('file');
    $this->post('/imports', ['file' => UploadedFile::fake()->create('besar.csv', 3000, 'text/csv')])->assertSessionHasErrors('file');
    expect(Storage::disk('local')->allFiles('imports'))->toBeEmpty();
});

test('token impor tidak bisa dipakai user lain', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $token = uploadCsv($this, "Tanggal,Keterangan,Nominal\n2026-12-02,Kopi,-25000\n");

    // Sesi user lain tidak memiliki token ini.
    $this->flushSession();
    $this->actingAs(User::factory()->create());
    $this->get(route('imports.show', $token))->assertNotFound();
    $this->post(route('imports.confirm', $token), ['date' => 0, 'description' => 1, 'amount' => 2, 'selected' => [0], 'wallet' => 'Tunai'])->assertNotFound();
    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('pemetaan kolom di luar jumlah kolom file ditolak', function () {
    $this->actingAs(User::factory()->create());
    $token = uploadCsv($this, "Tanggal,Keterangan,Nominal\n2026-12-02,Kopi,-25000\n");

    $this->get(route('imports.show', $token).'?date=0&description=1&amount=9')->assertSessionHasErrors('amount');
});

test('membatalkan impor menghapus file sementara', function () {
    $this->actingAs(User::factory()->create());
    $token = uploadCsv($this, "Tanggal,Keterangan,Nominal\n2026-12-02,Kopi,-25000\n");

    $this->delete(route('imports.destroy', $token))->assertRedirect(route('imports.create'));
    expect(Storage::disk('local')->allFiles('imports'))->toBeEmpty();
});

/* ---------- Laporan & export ---------- */

test('laporan bulanan menghitung total, selisih, rasio menabung, dan kategori', function () {
    $user = User::factory()->create();
    $food = Category::withoutGlobalScopes()->where('workspace_id', $user->current_workspace_id)->where('name', 'Makan & minum')->first();
    Transaction::factory()->forUser($user)->create(['type' => 'income', 'amount' => 1000000, 'transaction_date' => '2026-11-05', 'category_id' => null]);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 250000, 'transaction_date' => '2026-11-10', 'category_id' => $food->id]);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 999999, 'transaction_date' => '2026-12-01', 'category_id' => $food->id]);

    $this->actingAs($user)->get('/reports?month=2026-11')
        ->assertOk()
        ->assertSee('November 2026')
        ->assertSee('Rp 1.000.000')
        ->assertSee('Rp 250.000')
        ->assertSee('+Rp 750.000')
        ->assertSee('75,0%')
        ->assertSee('Makan &amp; minum', false)
        ->assertDontSee('Rp 999.999');
});

test('laporan tidak menampilkan data workspace lain', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Transaction::factory()->forUser($other)->create(['type' => 'expense', 'amount' => 777777, 'transaction_date' => now()]);

    $this->actingAs($user)->get('/reports')->assertOk()->assertDontSee('Rp 777.777');
});

test('format bulan laporan divalidasi', function () {
    $this->actingAs(User::factory()->create())->get('/reports?month=2026-13')->assertSessionHasErrors('month');
});

test('export CSV berisi transaksi bulan terpilih, aman dari CSV injection, dan terisolasi', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 25000, 'transaction_date' => '2026-12-02', 'note' => '=HYPERLINK("http://jahat")', 'wallet' => 'Tunai']);
    Transaction::factory()->forUser($user)->create(['type' => 'income', 'amount' => 500000, 'transaction_date' => '2026-12-03', 'note' => 'Honor']);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 1, 'transaction_date' => '2026-11-30', 'note' => 'Bulan lalu']);
    Transaction::factory()->forUser($other)->create(['type' => 'expense', 'amount' => 9, 'transaction_date' => '2026-12-02', 'note' => 'Milik orang lain']);

    $response = $this->actingAs($user)->get('/reports/export?month=2026-12');
    $response->assertOk()->assertDownload('kasku-transaksi-20261201-20261231.csv');
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $csv = $response->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Tanggal,Tipe,Kategori')
        ->toContain("'=HYPERLINK")
        ->toContain('2026-12-03,Pemasukan')
        ->toContain('500000,500000')
        ->toContain('25000,-25000')
        ->not->toContain('Bulan lalu')
        ->not->toContain('Milik orang lain');
});

test('export rentang tanggal kustom', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['transaction_date' => '2026-10-15', 'note' => 'Oktober']);
    Transaction::factory()->forUser($user)->create(['transaction_date' => '2026-12-15', 'note' => 'Desember']);

    $csv = $this->actingAs($user)->get('/reports/export?from=2026-10-01&to=2026-10-31')->streamedContent();
    expect($csv)->toContain('Oktober')->not->toContain('Desember');

    $this->get('/reports/export?from=2026-10-31&to=2026-10-01')->assertSessionHasErrors('to');
});

test('laporan PDF bulanan berisi data workspace sendiri saja', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 25000, 'transaction_date' => '2026-12-02', 'note' => 'Makan siang']);
    Transaction::factory()->forUser($other)->create(['type' => 'expense', 'amount' => 9, 'transaction_date' => '2026-12-02', 'note' => 'Milik orang lain']);

    $response = $this->actingAs($user)->get('/reports/pdf?month=2026-12');
    $response->assertOk()->assertDownload('kasku-laporan-2026-12.pdf');
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');

    // Isi view yang dirender (PDF terkompresi, jadi cek lewat HTML-nya).
    $html = view('reports.pdf', [
        'r' => app(MonthlyReport::class)->build(Carbon::parse('2026-12-01')),
        'transactions' => Transaction::whereMonth('transaction_date', 12)->get(),
        'workspace' => null,
    ])->render();
    expect($html)->toContain('Makan siang')->toContain('Rp 25.000')->not->toContain('Milik orang lain');

    $this->get('/reports/pdf?month=bukan-bulan')->assertSessionHasErrors('month');
});

test('impor dan laporan butuh login dan akses aktif', function () {
    $this->get('/reports')->assertRedirect('/login');
    $this->get('/imports/create')->assertRedirect('/login');
    $this->actingAs(User::factory()->trialExpired()->create())->get('/reports')->assertRedirect(route('upgrade'));
});

/* ---------- Perintah terjadwal ---------- */

test('orders:expire-stale hanya menandai order pending yang lewat batas', function () {
    $user = User::factory()->create();
    $stale = Order::factory()->for($user)->create(['expires_at' => now()->subHours(2)]);
    $fresh = Order::factory()->for($user)->create(['expires_at' => now()->addHour()]);
    $paid = Order::factory()->for($user)->create(['expires_at' => now()->subHours(2)]);
    $paid->forceFill(['status' => Order::PAID, 'paid_at' => now()])->save();

    $this->artisan('orders:expire-stale')->assertSuccessful();

    expect($stale->fresh()->status)->toBe(Order::EXPIRED)
        ->and($fresh->fresh()->status)->toBe(Order::PENDING)
        ->and($paid->fresh()->status)->toBe(Order::PAID);
});

test('scans:prune menghapus scan lama yang tidak disimpan beserta fotonya', function () {
    $user = User::factory()->create();
    Storage::disk('local')->put('receipts/old.jpg', 'x');
    Storage::disk('local')->put('receipts/new.jpg', 'x');
    [$old, $new] = app(CurrentWorkspace::class)->runAs($user->current_workspace_id, fn () => [
        ReceiptScan::create(['user_id' => $user->id, 'status' => 'done', 'image_path' => 'receipts/old.jpg']),
        ReceiptScan::create(['user_id' => $user->id, 'status' => 'done', 'image_path' => 'receipts/new.jpg']),
    ]);
    ReceiptScan::withoutGlobalScopes()->whereKey($old->id)->update(['created_at' => now()->subDays(2)]);

    $this->artisan('scans:prune')->assertSuccessful();

    expect(ReceiptScan::withoutGlobalScopes()->pluck('id')->all())->toBe([$new->id]);
    Storage::disk('local')->assertMissing('receipts/old.jpg');
    Storage::disk('local')->assertExists('receipts/new.jpg');
});

test('transaksi di hari terakhir bulan ikut dihitung di laporan dan export', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 123456, 'transaction_date' => '2026-11-30', 'note' => 'Akhir bulan']);

    expect(Transaction::withoutGlobalScopes()->first()->getRawOriginal('transaction_date'))->toBe('2026-11-30');
    $this->actingAs($user)->get('/reports?month=2026-11')->assertSee('Rp 123.456');
    expect($this->get('/reports/export?month=2026-11')->streamedContent())->toContain('Akhir bulan');
});

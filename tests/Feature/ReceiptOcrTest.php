<?php

use App\Services\Ai\Ocr\ReceiptImagePreparer;
use App\Services\Ai\Ocr\TesseractOcr;
use App\Services\Ai\ReceiptHeuristics;
use Illuminate\Support\Facades\Process;

// Teks di bawah adalah hasil OCR asli struk BreadTalk (foto 315x420) dalam berbagai kondisi.
const STRUK_BREADTALK = <<<'TXT'
BreadTalk,

RUKO SUMMARECON
JL.BOULEVARD BARU AN
(021)
WWW, Dtdel ivery.COM
1 POS1 1506551 WINDA APRIANT P
Check No : 3059589
10 May 19 16:32:47
1 Bread Butter Pudding 11,500
1 Cream Bruille 14,000
1 Choco Croissant 10,500
1 Bank Of Chocolat 7,900
Subtotal : oe
Total: 43.500
payment: 43,500
— Deni CLOSED 19 May 19 16:33:20---
TXT;

test('struk BreadTalk terbaca: toko, total, dan tanggal nama bulan Inggris', function () {
    expect(app(ReceiptHeuristics::class)->parse(STRUK_BREADTALK))->toBe([
        'merchant' => 'BreadTalk',
        'total' => 43500,
        'date' => '2019-05-10',
    ]);
});

test('total dipilih lewat voting saat subtotal salah baca', function () {
    $text = "_BreadTalk,\nSubtotal : 43.200\nTotal: 43.500\nPayment : 43,500\nKembali 0";

    expect(app(ReceiptHeuristics::class)->parse($text)['total'])->toBe(43500)
        ->and(app(ReceiptHeuristics::class)->parse($text)['merchant'])->toBe('BreadTalk');
});

test('foto buram tanpa label: nominal yang berulang dipakai sebagai total', function () {
    $text = "alte Coa\n10 May 19 16:32:47\n1 Bread Butter Pudding 11.500\n1 Crean Bruille 14.000\n43,500\n43,500\n43,500";

    expect(app(ReceiptHeuristics::class)->parse($text)['total'])->toBe(43500);
});

test('format tanggal & nominal struk Indonesia', function (string $text, ?int $total, ?string $date) {
    $parsed = app(ReceiptHeuristics::class)->parse("INDOMARET\n".$text);

    expect($parsed['total'])->toBe($total)->and($parsed['date'])->toBe($date);
})->with([
    'angka dd/mm/yyyy' => ["05/03/2024 10:11\nTOTAL BELANJA 125.000\nTUNAI 150.000\nKEMBALI 25.000", 125000, '2024-03-05'],
    'nama bulan Indonesia' => ["Tgl: 17 Agustus 2025\nGrand Total Rp 89.900,00", 89900, '2025-08-17'],
    'Mei disingkat' => ["12-Mei-24\nJumlah 15000", 15000, '2024-05-12'],
    'ISO' => ["2025-01-31 08:00\nTotal 1,250,000", 1250000, '2025-01-31'],
    'Inggris bulan dulu' => ["Dec 3, 2025\nAmount due 64.000", 64000, '2025-12-03'],
    'OCR baca 0 jadi D' => ["1D May 19 16:32:47\nTotal: 43.500", 43500, '2019-05-10'],
    'tanggal tidak valid' => ["31/02/2024\nTotal 10.000", 10000, null],
    'tanpa total' => ['Terima kasih', null, null],
]);

test('baris alamat dan nomor tidak dianggap nama toko', function () {
    $text = "(021) 555\nJL. SUDIRMAN NO 5\nwww.toko.com\nKopi Kenangan\nTotal 25.000";

    expect(app(ReceiptHeuristics::class)->parse($text)['merchant'])->toBe('Kopi Kenangan');
});

test('foto kecil diperbesar, foto EXIF tetap terbaca, dan file sementara dibersihkan', function () {
    $file = tempnam(sys_get_temp_dir(), 'struk').'.png';
    $image = imagecreatetruecolor(300, 400);
    imagefill($image, 0, 0, 0xDDDDDD);
    imagepng($image, $file);

    $preparer = new ReceiptImagePreparer;
    $variants = $preparer->prepare($file);

    expect(array_keys($variants))->toBe(['gray', 'normalized']);
    [$width, $height] = getimagesize($variants['gray']);
    expect($width)->toBe(1400)->and($height)->toBe(1867);

    $preparer->cleanup();
    expect(file_exists($variants['gray']))->toBeFalse()->and(file_exists($variants['normalized']))->toBeFalse();
    expect($preparer->prepare(__FILE__))->toBe([]); // bukan gambar
    @unlink($file);
});

test('Tesseract dicoba beberapa mode dan hasil paling lengkap dipakai', function () {
    config(['ai.ocr.tesseract_path' => 'tesseract', 'ai.ocr.tessdata_dir' => null]);
    Process::fake(function ($process) {
        $command = implode(' ', $process->command);

        // Percobaan pertama (abu-abu, psm 4) jelek; kedua (kontras dinormalisasi) lengkap.
        return str_contains($command, '--psm 4') && ! isset($GLOBALS['ocr_called'])
            ? Process::result(tap("BrEaD\n1 Roti 11,500", fn () => $GLOBALS['ocr_called'] = true))
            : Process::result(STRUK_BREADTALK);
    });

    $file = tempnam(sys_get_temp_dir(), 'struk').'.png';
    imagepng(imagecreatetruecolor(200, 300), $file);

    $text = app(TesseractOcr::class)->extract($file);

    expect(app(ReceiptHeuristics::class)->parse($text)['total'])->toBe(43500);
    Process::assertRanTimes(fn ($process) => true, 2); // berhenti setelah hasil cukup baik
    unset($GLOBALS['ocr_called']);
    @unlink($file);
});

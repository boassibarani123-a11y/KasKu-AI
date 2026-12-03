<?php

namespace App\Services\Import\Contracts;

use App\Services\Import\ImportedRow;

/**
 * Sumber transaksi eksternal. Saat ini: file CSV mutasi. Nanti: aggregator bank (Brick, Finantier, dll.)
 * cukup mengimplementasikan interface ini; TransactionImporter (deteksi duplikat, simpan) tidak berubah.
 *
 * Implementasi TIDAK boleh menyimpan kredensial bank/e-wallet pengguna.
 */
interface TransactionSource
{
    /** Disimpan sebagai transactions.source. */
    public function sourceKey(): string;

    /** @return list<ImportedRow> */
    public function rows(): array;
}

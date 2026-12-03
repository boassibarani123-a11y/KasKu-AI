<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dompet terdaftar + saldo awal. transactions.wallet tetap berupa teks (kolom tugas kuliah);
        // saldo dihitung dari transaksi yang nama dompetnya sama, ditambah transfer.
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('icon', 40)->default('account_balance_wallet');
            $table->bigInteger('opening_balance')->default(0); // boleh minus (mis. kartu kredit)
            $table->timestamps();
            $table->unique(['workspace_id', 'name']);
        });

        Schema::create('wallet_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('to_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('transfer_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'transfer_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transfers');
        Schema::dropIfExists('wallets');
    }
};

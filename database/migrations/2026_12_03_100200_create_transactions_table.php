<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // user_id = pencatat transaksi (wajib untuk ketentuan tugas kuliah).
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10); // income | expense
            $table->unsignedBigInteger('amount'); // rupiah, tanpa desimal
            $table->date('transaction_date');
            $table->string('wallet', 50)->default('Tunai');
            $table->string('note', 255)->nullable();
            $table->string('source', 10)->default('manual'); // manual | import | scan | ai
            $table->timestamps();

            $table->index(['workspace_id', 'transaction_date']);
            $table->index(['workspace_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

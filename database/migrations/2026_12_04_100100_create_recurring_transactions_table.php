<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10); // income | expense
            $table->unsignedBigInteger('amount');
            $table->string('wallet', 50)->default('Tunai');
            $table->string('note', 255)->nullable();
            $table->string('frequency', 10); // weekly | monthly
            $table->unsignedTinyInteger('day'); // monthly: tanggal 1-31, weekly: 1 (Senin) - 7 (Minggu)
            $table->date('next_run_on');
            $table->date('last_run_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'next_run_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_transactions');
    }
};

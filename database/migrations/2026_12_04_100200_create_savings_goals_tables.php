<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('icon', 40)->default('savings');
            $table->unsignedBigInteger('target_amount');
            $table->date('deadline')->nullable();
            $table->timestamp('achieved_at')->nullable();
            $table->timestamps();
        });

        // Riwayat setoran (+) dan penarikan (-); saldo target = jumlah semua setoran.
        Schema::create('goal_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('savings_goal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->date('deposited_on');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_deposits');
        Schema::dropIfExists('savings_goals');
    }
};

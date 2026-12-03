<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Langganan Web Push per perangkat. Hanya endpoint + kunci publik browser; tidak ada data keuangan.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key', 255);
            $table->string('auth_token', 255);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('reminder_enabled')->default(false);
            $table->string('reminder_time', 5)->default('20:00'); // HH:MM, zona waktu aplikasi (WIB)
            $table->date('reminder_last_sent_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reminder_enabled', 'reminder_time', 'reminder_last_sent_on']);
        });
        Schema::dropIfExists('push_subscriptions');
    }
};

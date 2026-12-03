<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // UUID dari perangkat untuk transaksi yang dicatat offline: mencegah tercatat dua kali saat sinkron diulang.
            $table->uuid('client_ref')->nullable()->after('source');
            $table->unique(['workspace_id', 'client_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['workspace_id', 'client_ref']);
            $table->dropColumn('client_ref');
        });
    }
};

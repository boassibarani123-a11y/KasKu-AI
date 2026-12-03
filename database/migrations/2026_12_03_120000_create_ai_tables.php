<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pencatatan setiap aksi AI (dasar quota harian).
        Schema::create('ai_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20);              // categorize | receipt | insight | chat
            $table->string('status', 12)->default('queued'); // queued | ok | invalid | unavailable
            $table->string('provider', 20)->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        // Koreksi kategori milik workspace (tingkat 1 kategorisasi).
        Schema::create('category_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('description_key', 120); // deskripsi yang dinormalisasi
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();
            $table->unique(['workspace_id', 'type', 'description_key']);
        });

        Schema::create('receipt_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('pending'); // pending | processing | done | failed
            $table->string('image_path')->nullable();          // dihapus setelah transaksi disimpan
            $table->text('ocr_text')->nullable();
            $table->json('result')->nullable();                // {merchant,total,date,category_id,source}
            $table->string('error')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);                 // user | assistant
            $table->text('content')->nullable();
            $table->string('status', 10)->default('done'); // pending | done | failed
            $table->timestamps();
            $table->index(['workspace_id', 'id']);
        });

        Schema::create('ai_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->json('content');                  // {insight, tips[]}
            $table->string('source', 10)->default('ai'); // ai | rule
            $table->timestamps();
            $table->index(['workspace_id', 'month']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            // Siapa yang menentukan kategori: user | rule | ai | fallback
            $table->string('categorized_by', 10)->nullable()->after('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn('categorized_by'));
        Schema::dropIfExists('ai_insights');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('receipt_scans');
        Schema::dropIfExists('category_corrections');
        Schema::dropIfExists('ai_usage');
    }
};

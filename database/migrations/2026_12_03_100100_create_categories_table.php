<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('type', 10); // income | expense
            $table->string('icon', 40)->nullable(); // nama Material Symbol
            $table->string('color', 9)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['workspace_id', 'type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};

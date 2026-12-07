<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            $table->string('code', 10)->unique();
            $table->string('name', 64);
            $table->unsignedInteger('limit_count')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['poll_id', 'is_active', 'expires_at', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};

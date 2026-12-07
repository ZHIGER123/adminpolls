<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            $table->foreignId('short_link_id')->nullable()->constrained()->nullOnDelete();
            $table->string('short_link_code_snapshot', 10);
            $table->string('short_link_name_snapshot', 64);
            $table->char('visitor_hash', 64);
            $table->char('form_token_hash', 64)->unique();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('submitted_at');
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->timestamps();
            $table->unique(['short_link_id', 'visitor_hash']);
            $table->index(['poll_id', 'submitted_at']);
            $table->index(['short_link_id', 'submitted_at']);
            $table->index(['poll_id', 'is_excluded', 'is_suspicious', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responses');
    }
};

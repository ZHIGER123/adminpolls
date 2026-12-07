<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 255);
            $table->text('description');
            $table->string('status', 16)->default('draft');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'status', 'deleted_at']);
            $table->index(['status', 'created_at', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};

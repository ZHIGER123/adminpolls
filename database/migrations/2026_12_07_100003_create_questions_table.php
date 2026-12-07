<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('text', 255);
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('position');
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->boolean('allow_other')->default(false);
            $table->timestamps();
            $table->unique(['poll_id', 'position']);
            $table->index(['poll_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};

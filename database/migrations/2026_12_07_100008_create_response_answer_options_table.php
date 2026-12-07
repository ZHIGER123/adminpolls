<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('response_answer_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('response_answer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('option_text_snapshot', 128);
            $table->unsignedInteger('position_snapshot');
            $table->boolean('is_other')->default(false);
            $table->string('other_text', 100)->nullable();
            $table->timestamps();
            $table->unique(['response_answer_id', 'poll_option_id']);
            $table->index(['poll_option_id', 'response_answer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answer_options');
    }
};

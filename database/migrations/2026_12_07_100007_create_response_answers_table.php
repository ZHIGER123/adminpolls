<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('response_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('response_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->string('question_text_snapshot', 255);
            $table->string('question_type_snapshot', 16);
            $table->text('text_value')->nullable();
            $table->unsignedTinyInteger('scale_value')->nullable();
            $table->timestamps();
            $table->unique(['response_id', 'question_id']);
            $table->index(['question_id', 'response_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};

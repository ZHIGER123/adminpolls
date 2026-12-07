<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_link_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $table->char('visitor_hash', 64);
            $table->dateTime('opened_at');
            $table->timestamps();
            $table->index(['short_link_id', 'visitor_hash', 'opened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_link_visits');
    }
};

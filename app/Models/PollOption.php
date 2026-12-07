<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PollOption extends Model
{
    protected $fillable = ['question_id', 'text', 'position'];

    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (PollOption $option): void {
            $option->normalized_text = Str::lower(trim($option->text));
        });
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}

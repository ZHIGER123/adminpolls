<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResponseAnswerOption extends Model
{
    protected $fillable = ['response_answer_id', 'poll_option_id', 'option_text_snapshot', 'position_snapshot', 'is_other', 'other_text'];

    use HasFactory;

    protected function casts(): array
    {
        return ['is_other' => 'boolean'];
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(ResponseAnswer::class, 'response_answer_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(PollOption::class, 'poll_option_id');
    }
}

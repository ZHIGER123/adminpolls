<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResponseAnswer extends Model
{
    protected $fillable = ['response_id', 'question_id', 'question_text_snapshot', 'question_type_snapshot', 'text_value', 'scale_value'];

    use HasFactory;

    protected function casts(): array
    {
        return ['scale_value' => 'integer'];
    }

    public function response(): BelongsTo
    {
        return $this->belongsTo(Response::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function selectedOptions(): HasMany
    {
        return $this->hasMany(ResponseAnswerOption::class)->orderBy('position_snapshot');
    }
}

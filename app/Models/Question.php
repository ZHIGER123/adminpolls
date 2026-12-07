<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = ['poll_id', 'type', 'text', 'is_required', 'position', 'min_choices', 'max_choices', 'scale_max', 'allow_other'];

    use HasFactory;

    public const TYPE_SINGLE = 'single';

    public const TYPE_MULTIPLE = 'multiple';

    public const TYPE_SCALE = 'scale';

    public const TYPE_TEXT = 'text';

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'allow_other' => 'boolean',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position');
    }
}

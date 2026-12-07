<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Response extends Model
{
    protected $fillable = ['poll_id', 'short_link_id', 'short_link_code_snapshot', 'short_link_name_snapshot', 'visitor_hash', 'form_token_hash', 'ip_address', 'user_agent', 'started_at', 'submitted_at', 'duration_seconds', 'is_suspicious', 'is_excluded'];

    use HasFactory;

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'is_suspicious' => 'boolean',
            'is_excluded' => 'boolean',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }
}

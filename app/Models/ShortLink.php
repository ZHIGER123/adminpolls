<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    protected $fillable = ['poll_id', 'code', 'name', 'limit_count', 'expires_at', 'is_active'];

    use HasFactory;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(ShortLinkVisit::class);
    }
}

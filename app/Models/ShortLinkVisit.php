<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShortLinkVisit extends Model
{
    protected $fillable = ['short_link_id', 'visitor_hash', 'opened_at'];

    use HasFactory;

    protected function casts(): array
    {
        return ['opened_at' => 'immutable_datetime'];
    }

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }
}

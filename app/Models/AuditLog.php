<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'actor_name_snapshot', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'ip_address'];

    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (AuditLog $record): never => throw new \LogicException('Audit records are immutable.'));
        static::deleting(fn (AuditLog $record): never => throw new \LogicException('Audit records are immutable.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

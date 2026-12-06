<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BroadcastAnnouncement extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'author_user_id',
        'title',
        'body',
        'target_audience',
        'target_program_id',
        'target_cohort',
        'priority',
        'send_email',
        'send_sms',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'send_email' => 'boolean',
            'send_sms' => 'boolean',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function targetProgram(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'target_program_id');
    }

    public function acknowledgments(): HasMany
    {
        return $this->hasMany(BroadcastAcknowledgment::class, 'announcement_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThan($this->expires_at);
    }

    public function isCritical(): bool
    {
        return $this->priority === 'critical';
    }

    public function priorityBadge(): string
    {
        return match ($this->priority) {
            'critical' => 'badge-denied',
            'urgent' => 'badge-review',
            default => 'badge-info',
        };
    }
}


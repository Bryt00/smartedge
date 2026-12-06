<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    public $timestamps = false;

    protected $appends = [
        'action',
        'payload',
        'user_name',
        'user_email',
    ];

    protected $fillable = [
        'user_id',
        'action_name',
        'entity_type',
        'entity_id',
        'details_json',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionAttribute(): string
    {
        return $this->action_name ?? '';
    }

    public function getPayloadAttribute(): ?array
    {
        return $this->details_json;
    }

    public function getUserNameAttribute(): ?string
    {
        return $this->user?->full_name;
    }

    public function getUserEmailAttribute(): ?string
    {
        return $this->user?->email;
    }

    public static function record(
        string $action,
        string $entityType,
        ?string $entityId = null,
        array $details = [],
        ?int $userId = null,
        ?Request $request = null
    ): void {
        try {
            $req = $request ?? request();
            self::query()->create([
                'user_id' => $userId ?? Auth::id(),
                'action_name' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details_json' => $details,
                'ip_address' => $req?->ip() ?? 'unknown',
                'user_agent' => substr((string) ($req?->userAgent() ?? ''), 0, 255),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}

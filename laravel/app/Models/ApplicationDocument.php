<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ApplicationDocument extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'application_id',
        'document_type',
        'original_name',
        'file_path',
        'file_size',
        'mime_type',
        'disk',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'verified' => 'badge-approved',
            'rejected' => 'badge-denied',
            default => 'badge-new',
        };
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        return number_format($bytes / 1024, 1) . ' KB';
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->document_type) {
            'transcript' => 'Academic Transcript / Certificate',
            'national_id' => 'National ID / Passport',
            'passport_photo' => 'Passport-size Photo',
            default => ucwords(str_replace('_', ' ', $this->document_type)),
        };
    }

    public function existsOnDisk(): bool
    {
        return Storage::disk($this->disk)->exists($this->file_path);
    }
}

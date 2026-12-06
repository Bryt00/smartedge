<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsAssignment extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'course_id',
        'course_module_id',
        'assessment_id',
        'title',
        'instructions',
        'max_score',
        'available_from',
        'due_at',
        'allow_late',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'available_from' => 'datetime',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LmsAssignmentSubmission::class, 'lms_assignment_id');
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->greaterThan($this->due_at);
    }

    public function isHardLocked(): bool
    {
        return $this->isPastDue() && ! $this->allow_late;
    }
}


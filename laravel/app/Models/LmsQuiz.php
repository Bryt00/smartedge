<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsQuiz extends Model
{
    use HasUuidIdentifier;

    protected $appends = [
        'passing_score',
    ];

    protected $fillable = [
        'uuid',
        'course_id',
        'course_module_id',
        'assessment_id',
        'title',
        'description',
        'time_limit_minutes',
        'max_attempts',
        'max_score',
        'available_from',
        'due_at',
        'allow_late',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'time_limit_minutes' => 'integer',
            'max_attempts' => 'integer',
            'max_score' => 'decimal:2',
            'available_from' => 'datetime',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
            'is_published' => 'boolean',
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

    public function questions(): HasMany
    {
        return $this->hasMany(LmsQuizQuestion::class, 'lms_quiz_id')->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(LmsQuizAttempt::class, 'lms_quiz_id');
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->greaterThan($this->due_at);
    }

    public function isHardLocked(): bool
    {
        return $this->isPastDue() && ! $this->allow_late;
    }

    public function getPassingScoreAttribute(): int
    {
        return 70;
    }
}


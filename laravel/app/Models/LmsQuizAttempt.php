<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsQuizAttempt extends Model
{
    use HasUuidIdentifier;

    protected $appends = [
        'is_passed',
    ];

    protected $fillable = [
        'uuid',
        'lms_quiz_id',
        'student_id',
        'attempt_number',
        'started_at',
        'expires_at',
        'submitted_at',
        'is_late',
        'answers_json',
        'grading_breakdown_json',
        'auto_score',
        'override_score',
        'final_score',
        'tutor_feedback',
        'overridden_by_user_id',
        'status',
        'ai_review_status',
        'ai_suggested_score',
        'ai_feedback_summary',
        'ai_model_used',
        'ai_graded_at',
        'approved_by_user_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'is_late' => 'boolean',
            'answers_json' => 'array',
            'grading_breakdown_json' => 'array',
            'auto_score' => 'decimal:2',
            'override_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'ai_suggested_score' => 'decimal:2',
            'ai_graded_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function overriddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by_user_id');
    }

    public function getIsPassedAttribute(): bool
    {
        $maxScore = (float) ($this->quiz?->max_score ?? 100);
        if ($maxScore <= 0) {
            return false;
        }

        return (((float) $this->final_score / $maxScore) * 100.0) >= 70.0;
    }
}


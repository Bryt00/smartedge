<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAssignmentSubmission extends Model
{
    use HasUuidIdentifier;

    protected $appends = [
        'github_url',
        'feedback',
    ];

    protected $fillable = [
        'uuid',
        'lms_assignment_id',
        'student_id',
        'submission_text',
        'repository_url',
        'file_path',
        'original_filename',
        'file_size',
        'is_late',
        'status',
        'score',
        'tutor_feedback',
        'ai_suggested_score',
        'ai_suggested_feedback',
        'ai_model_used',
        'ai_graded_at',
        'graded_by_user_id',
        'submitted_at',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_late' => 'boolean',
            'score' => 'decimal:2',
            'ai_suggested_score' => 'decimal:2',
            'ai_graded_at' => 'datetime',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(LmsAssignment::class, 'lms_assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by_user_id');
    }

    public function getGithubUrlAttribute(): ?string
    {
        return $this->repository_url;
    }

    public function getFeedbackAttribute(): ?string
    {
        return $this->tutor_feedback;
    }
}


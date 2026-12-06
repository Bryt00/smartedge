<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use App\Policies\CoursePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UsePolicy(CoursePolicy::class)]
class Course extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'code',
        'title',
        'program_id',
        'instructor_id',
        'status',
        'credit_hours',
        'prerequisite_course_id',
        'level',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'credit_hours' => 'integer',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(self::class, 'prerequisite_course_id');
    }

    public function subsequentCourses(): HasMany
    {
        return $this->hasMany(self::class, 'prerequisite_course_id');
    }

    public function isPrerequisiteMetFor(StudentProfile $student): bool
    {
        if (! $this->prerequisite_course_id) {
            return true;
        }

        return $student->enrollments()
            ->where('course_id', $this->prerequisite_course_id)
            ->where('status', 'completed')
            ->exists();
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(InstructorProfile::class, 'instructor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('week_number');
    }

    public function lmsAssignments(): HasMany
    {
        return $this->hasMany(LmsAssignment::class)->orderBy('due_at');
    }

    public function lmsQuizzes(): HasMany
    {
        return $this->hasMany(LmsQuiz::class)->orderBy('due_at');
    }

    public function forumThreads(): HasMany
    {
        return $this->hasMany(CourseForumThread::class)
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at');
    }
}

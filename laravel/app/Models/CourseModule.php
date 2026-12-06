<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseModule extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'course_id',
        'week_number',
        'title',
        'summary',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LessonItem::class)->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LmsAssignment::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(LmsQuiz::class);
    }
}


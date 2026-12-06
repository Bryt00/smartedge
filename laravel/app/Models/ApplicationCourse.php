<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationCourse extends Model
{
    protected $table = 'application_courses';

    protected $fillable = [
        'application_id',
        'program_id',
        'course_id',
        'course_code',
        'course_title',
        'category',
        'tuition_fee',
    ];

    protected function casts(): array
    {
        return [
            'tuition_fee' => 'decimal:2',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}


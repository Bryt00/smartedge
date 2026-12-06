<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSlot extends Model
{
    use HasUuidIdentifier;

    public const DAYS_ORDER = [
        'Monday' => 1,
        'Tuesday' => 2,
        'Wednesday' => 3,
        'Thursday' => 4,
        'Friday' => 5,
        'Saturday' => 6,
    ];

    protected $fillable = [
        'uuid',
        'course_section_id',
        'classroom_id',
        'day_of_week',
        'start_time',
        'end_time',
        'session_type',
        'notes',
    ];

    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function getFormattedTimeRangeAttribute(): string
    {
        try {
            $start = Carbon::parse($this->start_time)->format('H:i');
            $end = Carbon::parse($this->end_time)->format('H:i');

            return "{$start} – {$end}";
        } catch (\Throwable) {
            return "{$this->start_time} – {$this->end_time}";
        }
    }

    public function getDayOrderAttribute(): int
    {
        return self::DAYS_ORDER[$this->day_of_week] ?? 7;
    }
}


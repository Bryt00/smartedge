<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cohort extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'name',
        'code',
        'program_id',
        'delivery_mode',
        'study_schedule',
        'start_date',
        'end_date',
        'application_open_date',
        'application_close_date',
        'intake_capacity',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'application_open_date' => 'date',
            'application_close_date' => 'date',
            'intake_capacity' => 'integer',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Strictly auto-generate a collision-free cohort code:
     * Formula: {PROGRAM-CODE}–{YEAR}–{SCHEDULE}–{UNIQUE-SUFFIX}
     * e.g. SWE-2026-DAY-A1
     */
    public static function generateUniqueCode(
        ?int $programId = null,
        ?string $startDate = null,
        ?string $studySchedule = null,
        ?int $excludeCohortId = null
    ): string {
        $programCode = 'GEN';
        if ($programId) {
            $program = Program::query()->find($programId);
            if ($program) {
                $name = trim((string) $program->name);
                $map = [
                    'Software Engineering' => 'SWE',
                    'Web Development' => 'WD',
                    'IT Network System Administration' => 'NET',
                    'Low Voltage Cabling' => 'LVC',
                    'Database Systems & Data Analytics' => 'DATA',
                    'Digital Foundations & Career Launch' => 'FND',
                    'Cybersecurity' => 'CYB',
                    'Hardware & Maintenance' => 'HW',
                    'Artificial Intelligence & Productivity' => 'AI',
                ];

                if (isset($map[$name])) {
                    $programCode = $map[$name];
                } else {
                    $words = preg_split('/[\s&+\-_]+/', $name) ?: [];
                    $stopWords = ['and', 'or', 'the', 'of', 'for', 'in', '&'];
                    $initials = '';
                    foreach ($words as $w) {
                        if (! in_array(strtolower($w), $stopWords, true) && strlen($w) > 0) {
                            $initials .= strtoupper($w[0]);
                        }
                    }
                    $programCode = strlen($initials) >= 2
                        ? substr($initials, 0, 4)
                        : strtoupper(substr((string) preg_replace('/[^A-Za-z]/', '', $name), 0, 4));
                }
            }
        }

        $year = $startDate ? (date('Y', strtotime($startDate)) ?: date('Y')) : date('Y');

        $sched = strtoupper(trim((string) $studySchedule));
        $schedMap = [
            'DAY' => 'DAY',
            'DAY INTENSIVE' => 'DAY',
            'MORNING' => 'DAY',
            'EVENING' => 'EVE',
            'EVENING TRACK' => 'EVE',
            'NIGHT' => 'EVE',
            'WEEKEND' => 'WKD',
            'WEEKENDS' => 'WKD',
            'SATURDAY' => 'WKD',
            'ONLINE' => 'ONL',
            'SELF-PACED' => 'ONL',
            'REMOTE' => 'ONL',
            'HYBRID' => 'HYB',
        ];
        $scheduleCode = $schedMap[$sched] ?? (strlen($sched) >= 3 ? substr((string) preg_replace('/[^A-Z]/', '', $sched), 0, 3) : 'DAY');
        if (empty($scheduleCode)) {
            $scheduleCode = 'DAY';
        }

        $base = "{$programCode}-{$year}-{$scheduleCode}";

        // Search for next available sequential suffix (A1, A2... B1... Z9)
        $letters = range('A', 'Z');
        for ($l = 0; $l < 26; $l++) {
            for ($n = 1; $n <= 9; $n++) {
                $candidate = "{$base}-{$letters[$l]}{$n}";
                $exists = self::query()
                    ->where('code', $candidate)
                    ->when($excludeCohortId, static fn ($q) => $q->where('id', '!=', $excludeCohortId))
                    ->exists();

                if (! $exists) {
                    return $candidate;
                }
            }
        }

        return "{$base}-" . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    public function courseSections(): HasMany
    {
        return $this->hasMany(CourseSection::class, 'cohort_name', 'name');
    }

    public function enrolledStudentsCount(): int
    {
        return StudentProfile::query()
            ->where(function ($q): void {
                $q->where('cohort_id', $this->id)
                    ->orWhere('cohort', $this->name);
            })
            ->where('status', 'active')
            ->count();
    }

    public function waitlistedCount(): int
    {
        return Application::query()
            ->where(function ($q): void {
                $q->where('cohort_id', $this->id)
                    ->orWhere(function ($sub): void {
                        $sub->whereNull('cohort_id')
                            ->where('program_id', $this->program_id);
                    });
            })
            ->where('status', 'waitlisted')
            ->count();
    }

    public function capacityPercentage(): int
    {
        $cap = max(1, $this->intake_capacity ?: 40);
        return (int) min(100, round(($this->enrolledStudentsCount() / $cap) * 100));
    }

    public function isAtCapacity(): bool
    {
        return $this->enrolledStudentsCount() >= max(1, $this->intake_capacity ?: 40);
    }

    public function seatsLeft(): int
    {
        return max(0, ($this->intake_capacity ?: 40) - $this->enrolledStudentsCount());
    }

    public function isApplicationOpen(): bool
    {
        if (in_array($this->status, ['completed', 'archived'], true)) {
            return false;
        }

        $today = now()->startOfDay();

        if ($this->application_open_date && $today->isBefore($this->application_open_date)) {
            return false;
        }

        if ($this->application_close_date && $today->isAfter($this->application_close_date)) {
            return false;
        }

        return true;
    }
}


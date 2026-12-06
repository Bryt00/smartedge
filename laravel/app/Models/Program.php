<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = [
        'name',
        'tagline',
        'category',
        'duration',
        'delivery_modes',
        'mode_label',
        'image',
        'description',
        'status',
        'intake_capacity',
    ];

    protected function casts(): array
    {
        return [
            'intake_capacity' => 'integer',
        ];
    }

    public function enrolledStudentsCount(): int
    {
        return StudentProfile::query()
            ->where('program_name', $this->name)
            ->where('status', 'active')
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

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function openCohorts(): HasMany
    {
        return $this->hasMany(Cohort::class)->whereNotIn('status', ['completed', 'archived'])->orderBy('start_date');
    }

    public function adjustCapacity(int $newCapacity): void
    {
        $this->update(['intake_capacity' => max(1, $newCapacity)]);
    }
}

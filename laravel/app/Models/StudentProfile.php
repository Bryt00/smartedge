<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use App\Policies\StudentProfilePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[UsePolicy(StudentProfilePolicy::class)]
class StudentProfile extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'student_number',
        'user_id',
        'application_id',
        'first_name',
        'last_name',
        'email',
        'personal_email',
        'phone',
        'program_name',
        'photo_path',
        'cohort',
        'cohort_id',
        'status',
        'temporary_password',
        'conduct_accepted_at',
        'admission_notified_at',
    ];

    protected $hidden = [
        'temporary_password',
    ];

    protected $appends = [
        'full_name',
        'photo_url',
    ];

    protected function casts(): array
    {
        return [
            'conduct_accepted_at' => 'datetime',
            'admission_notified_at' => 'datetime',
            'temporary_password' => 'encrypted',
        ];
    }

    /**
     * Resolve the student profile that belongs to the given account.
     *
     * The email fallback only applies to profiles that are not linked to another
     * user account, so a shared/renamed email can never expose another student's
     * record.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('user_id', $user->id)
                ->orWhere(function (Builder $query) use ($user): void {
                    $query->whereNull('user_id')
                        ->where('email', $user->email);
                });
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function cohortRelation(): BelongsTo
    {
        return $this->belongsTo(Cohort::class, 'cohort_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'student_id');
    }

    public function assessmentResults(): HasMany
    {
        return $this->hasMany(AssessmentResult::class, 'student_id');
    }

    public function financeRecords(): HasMany
    {
        return $this->hasMany(FinanceRecord::class, 'student_id');
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'student_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo_path) {
            if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
                return $this->photo_path;
            }

            if (Storage::disk('public')->exists($this->photo_path)) {
                return Storage::disk('public')->url($this->photo_path);
            }
        }

        return asset('assets/images/smartedge-logo.png');
    }

    public function isGraduated(): bool
    {
        return $this->status === 'graduated';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isWithdrawn(): bool
    {
        return $this->status === 'withdrawn';
    }

    public function isInactive(): bool
    {
        return $this->status === 'inactive';
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'graduated' => 'badge-approved',
            'active' => 'badge-active',
            'withdrawn' => 'badge-denied',
            'inactive' => 'badge-review',
            default => 'badge-pending',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'graduated' => 'Graduated (Alumnus)',
            'active' => 'Active Student',
            'withdrawn' => 'Withdrawn',
            'inactive' => 'Inactive / On Leave',
            default => ucfirst((string) $this->status),
        };
    }
}

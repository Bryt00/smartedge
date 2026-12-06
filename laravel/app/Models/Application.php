<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Admissions\AdmitApplicantAction;
use App\Actions\Admissions\SubmitApplicationAction;
use App\Models\Concerns\HasUuidIdentifier;
use App\Policies\ApplicationPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UsePolicy(ApplicationPolicy::class)]
class Application extends Model
{
    use HasUuidIdentifier;

    public $timestamps = false;
    protected $keyType = 'string';

    protected $appends = [
        'full_name',
        'chosen_program',
        'applied_courses_list',
    ];

    protected $fillable = [
        'uuid',
        'application_reference',
        'program_id',
        'cohort_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'date_of_birth',
        'nationality',
        'applicant_type',
        'program_category',
        'program_name',
        'selected_courses',
        'award_level',
        'delivery_mode',
        'study_schedule',
        'funding_type',
        'highest_education',
        'emergency_contact',
        'emergency_phone',
        'address',
        'message',
        'consent_at',
        'ip_address',
        'status',
        'submitted_at',
        'admission_notes',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'consent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'selected_courses' => 'array',
        ];
    }

    public function applicationCourses(): HasMany
    {
        return $this->hasMany(ApplicationCourse::class);
    }

    public function appliedPrograms()
    {
        return $this->belongsToMany(Program::class, 'application_courses', 'application_id', 'program_id');
    }

    /**
     * Get list of applied course/program names as an array.
     *
     * @return string[]
     */
    public function getAppliedCoursesListAttribute(): array
    {
        if (is_array($this->selected_courses) && $this->selected_courses !== []) {
            return array_values(array_filter(array_map(
                static fn ($c) => is_array($c) ? ($c['name'] ?? '') : (string) $c,
                $this->selected_courses
            )));
        }

        if ($this->program_name) {
            return array_values(array_filter(array_map('trim', explode(',', $this->program_name))));
        }

        return [];
    }

    public function getChosenProgramAttribute(): string
    {
        return $this->program_name ?? '';
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function financeRecord(): HasOne
    {
        return $this->hasOne(FinanceRecord::class);
    }

    public function workflowCase(): HasOne
    {
        return $this->hasOne(WorkflowCase::class, 'source_id', 'id')
            ->where('source_type', 'application');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * Backward-compatible delegation to SubmitApplicationAction.
     */
    public static function submitWithCase(array $validated, string $ipAddress, array $uploadedFiles = []): self
    {
        return app(SubmitApplicationAction::class)->execute($validated, $ipAddress, $uploadedFiles);
    }

    /**
     * Backward-compatible delegation to AdmitApplicantAction.
     */
    public function enrollAsStudent(?User $admittedBy = null): StudentProfile
    {
        $actor = $admittedBy ?? auth()->user();
        if (! $actor instanceof User) {
            $actor = User::query()
                ->whereHas('roles', static fn ($q) => $q->whereIn('slug', ['super_admin', 'academy_director', 'admissions_leadership']))
                ->first()
                ?? User::query()->firstOrFail();
        }

        return app(AdmitApplicantAction::class)->execute($this, $actor);
    }

    /**
     * Synchronize application status and enrollment when an attached WorkflowCase transitions.
     */
    public function onWorkflowDecision(string $workflowStatus, ?User $actor = null): void
    {
        if ($workflowStatus === 'Approved') {
            $this->enrollAsStudent($actor);

            return;
        }

        if ($workflowStatus === 'Denied') {
            $this->update(['status' => 'denied']);

            return;
        }

        if (in_array($workflowStatus, ['Pending', 'Under Review', 'Assigned'], true) && $this->status === 'new') {
            $this->update(['status' => 'review']);
        }
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function isWaitlisted(): bool
    {
        return $this->status === 'waitlisted';
    }
}

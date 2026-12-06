<?php

declare(strict_types=1);

namespace App\Models;

use App\Policies\WorkflowCasePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

#[UsePolicy(WorkflowCasePolicy::class)]
class WorkflowCase extends Model
{
    protected $primaryKey = 'case_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public const FINAL_STATUSES = ['Approved', 'Denied', 'Closed'];
    public const STAGES = [
        'Submitted',
        'Assigned',
        'Under Review',
        'Pending Decision',
        'Approved / Denied',
        'Closed',
    ];

    protected $fillable = [
        'case_id',
        'department_id',
        'title',
        'requester_type',
        'status',
        'stage',
        'assigned_staff_id',
        'assigned_name',
        'priority',
        'confidentiality',
        'source_type',
        'source_id',
        'decision_reason',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_staff_id', 'staff_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'source_id', 'id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(CaseHistory::class, 'case_id', 'case_id')
            ->orderByDesc('created_at');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(WorkflowCaseNote::class, 'case_id', 'case_id')
            ->orderByDesc('created_at');
    }

    public function isSlaBreached(): bool
    {
        if (in_array($this->status, self::FINAL_STATUSES, true)) {
            return false;
        }

        $slaHours = (int) Setting::get('admissions_sla_hours', 48);

        return $this->created_at !== null && $this->created_at->lessThan(now()->subHours($slaHours));
    }

    public function applyTransition(User $actor, string $action, string $reason): self
    {
        $action = $action === 'advance' ? 'next' : $action;

        if (! in_array($action, ['approve', 'deny', 'pending', 'next'], true)) {
            throw new InvalidArgumentException('Invalid case action.');
        }

        if (in_array($action, ['approve', 'deny', 'pending'], true) && mb_strlen(trim($reason)) < 8) {
            throw new InvalidArgumentException('Provide a clear decision reason of at least 8 characters.');
        }

        return DB::transaction(function () use ($actor, $action, $reason): self {
            /** @var self $lockedCase */
            $lockedCase = self::query()
                ->with('department')
                ->where('case_id', $this->case_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedCase->status, self::FINAL_STATUSES, true)) {
                throw new ConflictHttpException('This case is final. A formal reopen workflow is required.');
            }

            if (! $actor->can('transition', [$lockedCase, $action])) {
                throw new AccessDeniedHttpException('Your account is not authorized for this action.');
            }

            $oldStatus = $lockedCase->status;
            $oldStage = $lockedCase->stage;
            $newStatus = $oldStatus;
            $newStage = $oldStage;

            if ($action === 'approve') {
                $newStatus = 'Approved';
                $newStage = 'Approved / Denied';
            } elseif ($action === 'deny') {
                $newStatus = 'Denied';
                $newStage = 'Approved / Denied';
            } elseif ($action === 'pending') {
                $newStatus = 'Pending';
                $newStage = 'Pending Decision';
            } else {
                $idx = array_search($oldStage, self::STAGES, true);
                $nextIdx = min(($idx === false ? 0 : $idx) + 1, count(self::STAGES) - 1);
                $newStage = self::STAGES[$nextIdx];
                $newStatus = match ($newStage) {
                    'Assigned' => 'Assigned',
                    'Under Review' => 'Under Review',
                    'Pending Decision' => 'Pending',
                    'Closed' => 'Closed',
                    default => $oldStatus,
                };
            }

            $lockedCase->status = $newStatus;
            $lockedCase->stage = $newStage;
            $lockedCase->decision_reason = $reason ?: 'Stage advanced by authorized user.';
            if (in_array($newStatus, self::FINAL_STATUSES, true)) {
                $lockedCase->resolved_at = now();
            }
            $lockedCase->save();

            CaseHistory::query()->create([
                'case_id' => $lockedCase->case_id,
                'user_id' => $actor->id,
                'action_name' => $action,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'old_stage' => $oldStage,
                'new_stage' => $newStage,
                'reason' => $lockedCase->decision_reason,
                'created_at' => now(),
            ]);

            if ($lockedCase->source_type === 'application' && ! empty($lockedCase->source_id)) {
                $application = Application::query()->find((int) $lockedCase->source_id);
                if ($application) {
                    $application->onWorkflowDecision($newStatus, $actor);
                }
            }

            AuditLog::record(
                'case_' . $action,
                'workflow_case',
                $lockedCase->case_id,
                [
                    'reason' => $lockedCase->decision_reason,
                    'old' => ['status' => $oldStatus, 'stage' => $oldStage],
                    'new' => ['status' => $newStatus, 'stage' => $newStage],
                ],
                (int) $actor->id
            );

            return $lockedCase;
        });
    }
}

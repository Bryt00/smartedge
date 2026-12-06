<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Models\AuditLog;
use App\Models\CaseHistory;
use App\Models\StaffProfile;
use App\Models\User;
use App\Models\WorkflowCase;
use Illuminate\Support\Facades\DB;

class AssignCaseStaffAction
{
    /**
     * Assign a workflow case to a staff member, update stage if needed,
     * record transition history and write an immutable audit log.
     */
    public function execute(WorkflowCase $case, StaffProfile $staff, User $actor): WorkflowCase
    {
        return DB::transaction(function () use ($case, $staff, $actor): WorkflowCase {
            $oldStaffId = $case->assigned_staff_id;
            $oldStaffName = $case->assigned_name;
            $oldStage = $case->stage;
            $oldStatus = $case->status;

            $newStage = $oldStage;
            $newStatus = $oldStatus;

            // If the case is still in 'Submitted' stage, advance to 'Assigned'
            if ($oldStage === 'Submitted' || $oldStatus === 'New') {
                $newStage = 'Assigned';
                $newStatus = 'Assigned';
            }

            $case->update([
                'assigned_staff_id' => $staff->staff_id,
                'assigned_name' => $staff->full_name,
                'stage' => $newStage,
                'status' => $newStatus,
            ]);

            CaseHistory::query()->create([
                'case_id' => $case->case_id,
                'user_id' => $actor->id,
                'action_name' => 'assign_staff',
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'old_stage' => $oldStage,
                'new_stage' => $newStage,
                'reason' => "Assigned to {$staff->full_name} ({$staff->staff_id}) by {$actor->full_name}",
                'created_at' => now(),
            ]);

            AuditLog::record(
                'case_staff_assigned',
                'workflow_case',
                $case->case_id,
                [
                    'previous_staff' => $oldStaffName ?: 'Unassigned',
                    'assigned_staff_id' => $staff->staff_id,
                    'assigned_staff_name' => $staff->full_name,
                    'assigned_by' => $actor->email,
                ],
                $actor->id
            );

            return $case->fresh();
        });
    }
}


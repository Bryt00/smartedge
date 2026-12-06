<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AssignmentActionRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DepartmentAssignment;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Throwable;

class StaffAssignmentController extends Controller
{
    public function handleAction(AssignmentActionRequest $request): JsonResponse
    {
        return $this->update($request);
    }

    public function update(AssignmentActionRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        if (! $actor->can('manage', DepartmentAssignment::class)) {
            return response()->json(['ok' => false, 'error' => 'Not authorized to manage staff assignments.'], 403);
        }

        try {
            $department = Department::query()
                ->where('slug', $validated['department'])
                ->where('portal_status', 'Active')
                ->first();

            if (! $department) {
                return response()->json(['ok' => false, 'error' => 'Active department not found.'], 404);
            }

            $staff = StaffProfile::query()
                ->where('staff_id', $validated['staffId'])
                ->where('status', 'Active')
                ->first();

            if (! $staff) {
                return response()->json(['ok' => false, 'error' => 'Active staff member not found.'], 404);
            }

            if ($validated['operation'] === 'remove') {
                DepartmentAssignment::query()
                    ->where('department_id', $department->id)
                    ->where('staff_id', $staff->staff_id)
                    ->update([
                        'status' => 'inactive',
                        'updated_at' => now(),
                    ]);

                AuditLog::record(
                    'assignment_removed',
                    'department_assignment',
                    $department->slug . '|' . $staff->staff_id,
                    [],
                    (int) $actor->id,
                    $request
                );

                return response()->json(['ok' => true, 'message' => 'Assignment removed.']);
            }

            DepartmentAssignment::query()->updateOrCreate(
                [
                    'department_id' => $department->id,
                    'staff_id' => $staff->staff_id,
                ],
                [
                    'assigned_role' => $validated['assignedRole'],
                    'assignment_type' => $validated['assignmentType'],
                    'assigned_by_user_id' => $actor->id,
                    'assigned_by_name' => $actor->full_name,
                    'assigned_at' => now(),
                    'status' => 'active',
                    'updated_at' => now(),
                ]
            );

            AuditLog::record(
                'assignment_saved',
                'department_assignment',
                $department->slug . '|' . $staff->staff_id,
                [
                    'role' => $validated['assignedRole'],
                    'type' => $validated['assignmentType'],
                ],
                (int) $actor->id,
                $request
            );

            return response()->json(['ok' => true, 'message' => 'Staff assignment saved.']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'The assignment could not be saved.'], 500);
        }
    }
}

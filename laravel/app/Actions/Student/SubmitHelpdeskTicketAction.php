<?php

declare(strict_types=1);

namespace App\Actions\Student;

use App\Events\SupportTicketSubmitted;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\WorkflowCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class SubmitHelpdeskTicketAction
{
    /**
     * Submit an official inquiry or service request ticket from the student workspace.
     */
    public function execute(User $user, array $validated): WorkflowCase
    {
        $student = StudentProfile::query()
            ->forUser($user)
            ->first();

        if (! $student) {
            throw new AccessDeniedHttpException('Student profile not found.');
        }

        $department = Department::query()->where('slug', $validated['department'])->first();
        if (! $department) {
            throw new RuntimeException('Selected department desk is not available.');
        }

        $caseId = 'TKT-' . now()->format('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        /** @var WorkflowCase $ticket */
        $ticket = WorkflowCase::query()->create([
            'case_id' => $caseId,
            'department_id' => $department->id,
            'title' => 'Student Helpdesk: ' . $student->full_name . ' [' . $student->student_number . '] — ' . $validated['subject'],
            'requester_type' => 'Student',
            'status' => 'New',
            'stage' => 'Submitted',
            'priority' => $validated['priority'],
            'confidentiality' => 'standard',
            'source_type' => 'student',
            'source_id' => (string) $student->id,
            'decision_reason' => $validated['message'],
        ]);

        AuditLog::record('student_ticket_submitted', 'workflow_case', $caseId, [
            'student_number' => $student->student_number,
            'department' => $department->slug,
            'subject' => $validated['subject'],
        ]);

        SupportTicketSubmitted::dispatch($ticket, $student);

        return $ticket;
    }
}

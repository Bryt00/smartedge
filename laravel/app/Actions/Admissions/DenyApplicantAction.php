<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CaseHistory;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class DenyApplicantAction
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway
    ) {
    }

    /**
     * Formally deny an admissions application, log the rejection reason,
     * synchronize the workflow case and audit trail, and dispatch an SMS notice.
     */
    public function execute(Application $application, string $reason, User $deniedBy): Application
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = 'Application does not meet the minimum admissions criteria for this academic session.';
        }

        return DB::transaction(function () use ($application, $cleanReason, $deniedBy): Application {
            $oldStatus = $application->status;

            // 1. Update application status and store rejection reason
            $application->update([
                'status' => ApplicationStatus::Denied->value,
                'rejection_reason' => $cleanReason,
            ]);

            // 2. Synchronize attached WorkflowCase if exists
            $case = WorkflowCase::query()
                ->where('source_type', 'application')
                ->where('source_id', (string) $application->id)
                ->first();

            if ($case) {
                $caseOldStatus = $case->status;
                $caseOldStage = $case->stage;

                $case->update([
                    'status' => 'Denied',
                    'stage' => 'Approved / Denied',
                    'resolved_at' => now(),
                    'decision_reason' => $cleanReason,
                ]);

                CaseHistory::query()->create([
                    'case_id' => $case->case_id,
                    'user_id' => $deniedBy->id,
                    'action_name' => 'deny',
                    'old_status' => $caseOldStatus,
                    'new_status' => 'Denied',
                    'old_stage' => $caseOldStage,
                    'new_stage' => 'Approved / Denied',
                    'reason' => $cleanReason,
                    'created_at' => now(),
                ]);
            }

            // 3. Record immutable audit log
            AuditLog::record(
                'applicant_denied',
                'application',
                (string) $application->application_reference,
                [
                    'applicant_name' => $application->first_name . ' ' . $application->last_name,
                    'email' => $application->email,
                    'program_name' => $application->program_name,
                    'old_status' => $oldStatus,
                    'reason' => $cleanReason,
                    'denied_by' => $deniedBy->email,
                ],
                $deniedBy->id
            );

            // 4. Dispatch SMS notification if phone number is present
            if (! empty($application->phone)) {
                try {
                    $programTitle = $application->program_name ?: 'SmartEdge Tech Academy';
                    $smsMessage = "SmartEdge Admissions: Dear {$application->first_name}, your application ({$application->application_reference}) for {$programTitle} was not approved. Reason: {$cleanReason}";
                    $this->smsGateway->send($application->phone, $smsMessage);
                } catch (Throwable $e) {
                    report($e);
                }
            }

            return $application->fresh();
        });
    }
}


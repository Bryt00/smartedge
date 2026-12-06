<?php

declare(strict_types=1);

namespace App\Actions\Academic;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransitionStudentStatusAction
{
    public const ALLOWED_STATUSES = ['active', 'inactive', 'graduated', 'withdrawn'];

    /**
     * Transition a student's academic standing lifecycle status.
     *
     * @throws InvalidArgumentException
     */
    public function execute(StudentProfile $student, string $newStatus, ?string $reason, User $actor): StudentProfile
    {
        $targetStatus = strtolower(trim($newStatus));
        if (! in_array($targetStatus, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException("Invalid academic status '{$newStatus}'. Allowed: " . implode(', ', self::ALLOWED_STATUSES));
        }

        $oldStatus = $student->status;
        if ($oldStatus === $targetStatus) {
            return $student;
        }

        DB::transaction(function () use ($student, $oldStatus, $targetStatus, $reason, $actor): void {
            $student->status = $targetStatus;
            $student->save();

            // If account is placed on leave or withdrawn, immediately terminate active sessions
            if (in_array($targetStatus, ['inactive', 'withdrawn'], true) && $student->user_id) {
                DB::table('sessions')->where('user_id', $student->user_id)->delete();
            }

            AuditLog::record(
                'student_status_transitioned',
                'student_profile',
                (string) $student->id,
                [
                    'student_number' => $student->student_number,
                    'student_name' => $student->full_name,
                    'old_status' => $oldStatus,
                    'new_status' => $targetStatus,
                    'reason' => $reason ?: 'Administrative status transition',
                    'updated_by' => $actor->email,
                ],
                $actor->id
            );

            // Notify student if user account is linked
            if ($student->user_id) {
                $statusTitle = match ($targetStatus) {
                    'graduated' => '🎓 Official Graduation Status Conferred',
                    'active' => '✅ Academic Standing Re-Activated',
                    'inactive' => '⏸ Academic Status Set to Inactive / Leave of Absence',
                    'withdrawn' => '⚠️ Official Withdrawal Recorded',
                    default => 'Academic Status Update',
                };

                $statusBody = match ($targetStatus) {
                    'graduated' => "Congratulations! The SmartEdge Academic Council and Registrar have officially conferred your graduation in {$student->program_name}.",
                    'active' => "Your student profile has been re-activated in Good Academic Standing. Welcome back!",
                    'inactive' => "Your student account has been placed on Inactive / Leave status. Reason: " . ($reason ?: 'Administrative update'),
                    'withdrawn' => "Your institutional enrollment has been marked as Withdrawn. Reason: " . ($reason ?: 'Administrative record'),
                    default => "Your student status has been updated to {$targetStatus}.",
                };

                Notification::query()->create([
                    'user_id' => $student->user_id,
                    'channel' => 'portal',
                    'subject_name' => $statusTitle,
                    'message' => $statusBody,
                    'status' => 'queued',
                    'created_at' => now(),
                ]);
            }
        });

        return $student->refresh();
    }
}

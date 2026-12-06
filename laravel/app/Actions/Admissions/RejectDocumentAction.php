<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Throwable;

class RejectDocumentAction
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway
    ) {}

    /**
     * Mark an applicant's submitted document as rejected with feedback requesting a re-upload.
     */
    public function execute(ApplicationDocument $document, string $reason, User $staffUser): ApplicationDocument
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = 'Document scan or image does not meet institutional verification criteria.';
        }

        $document->update([
            'status' => 'rejected',
            'rejection_reason' => $cleanReason,
            'verified_at' => now(),
            'verified_by_user_id' => $staffUser->id,
        ]);

        $app = $document->application;

        AuditLog::record(
            'document_rejected',
            'application_document',
            (string) $document->id,
            [
                'document_type' => $document->document_type,
                'application_reference' => $app?->application_reference,
                'reason' => $cleanReason,
                'rejected_by' => $staffUser->email,
            ],
            $staffUser->id
        );

        // Dispatch SMS notice to applicant to re-upload on /admissions/status
        if ($app && ! empty($app->phone)) {
            try {
                $statusUrl = config('app.url', 'http://localhost:8000') . '/admissions/status';
                $msg = "SmartEdge Admissions: Your {$document->type_label} for application {$app->application_reference} requires re-upload. Reason: {$cleanReason}. Please re-upload at {$statusUrl}";
                $this->smsGateway->send($app->phone, $msg);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $document->fresh();
    }
}


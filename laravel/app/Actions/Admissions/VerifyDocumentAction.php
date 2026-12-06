<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\User;

class VerifyDocumentAction
{
    /**
     * Mark an applicant's submitted verification document as officially approved.
     */
    public function execute(ApplicationDocument $document, User $staffUser): ApplicationDocument
    {
        $document->update([
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by_user_id' => $staffUser->id,
            'rejection_reason' => null,
        ]);

        AuditLog::record(
            'document_verified',
            'application_document',
            (string) $document->id,
            [
                'document_type' => $document->document_type,
                'original_name' => $document->original_name,
                'application_reference' => $document->application?->application_reference,
                'verified_by' => $staffUser->email,
            ],
            $staffUser->id
        );

        return $document->fresh();
    }
}


<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\User;

class UpdateDossierNotesAction
{
    /**
     * Update internal admissions evaluation and dossier review notes on an applicant's file.
     */
    public function execute(Application $application, string $notes, User $staffUser): Application
    {
        $application->update([
            'admission_notes' => trim($notes),
        ]);

        AuditLog::record(
            'dossier_notes_updated',
            'application',
            (string) $application->application_reference,
            [
                'notes_preview' => strlen($notes) > 120 ? (substr($notes, 0, 117) . '...') : $notes,
                'updated_by' => $staffUser->email,
            ],
            $staffUser->id
        );

        return $application->fresh();
    }
}


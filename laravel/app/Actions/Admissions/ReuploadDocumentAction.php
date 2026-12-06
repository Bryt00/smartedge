<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReuploadDocumentAction
{
    /**
     * Re-upload a replacement file for a rejected or pending applicant document.
     */
    public function execute(ApplicationDocument $document, UploadedFile $file): ApplicationDocument
    {
        $app = $document->application;
        $appId = $app ? $app->id : 0;
        $disk = $document->disk ?: ($document->document_type === 'passport_photo' ? 'public' : 'local');

        // Delete previous file if exists
        if ($document->file_path && Storage::disk($disk)->exists($document->file_path)) {
            Storage::disk($disk)->delete($document->file_path);
        }

        $folder = $document->document_type === 'passport_photo' ? 'photos' : "documents/{$appId}";
        $newPath = $file->store($folder, $disk);

        $document->update([
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $newPath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'disk' => $disk,
            'status' => 'pending',
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by_user_id' => null,
        ]);

        // If passport photo, update linked student profile photo_path if already enrolled
        if ($document->document_type === 'passport_photo' && $app && $app->studentProfile) {
            $app->studentProfile->update([
                'photo_path' => $newPath,
            ]);
        }

        AuditLog::record(
            'document_reuploaded',
            'application_document',
            (string) $document->id,
            [
                'document_type' => $document->document_type,
                'application_reference' => $app?->application_reference,
                'new_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
            ]
        );

        return $document->fresh();
    }
}


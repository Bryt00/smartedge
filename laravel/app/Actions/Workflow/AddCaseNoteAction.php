<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Models\WorkflowCaseNote;

class AddCaseNoteAction
{
    /**
     * Add an internal discussion or resolution note to a workflow case timeline.
     */
    public function execute(WorkflowCase $case, string $noteText, User $author, bool $isInternal = true): WorkflowCaseNote
    {
        $cleanText = trim($noteText);

        $note = WorkflowCaseNote::query()->create([
            'case_id' => $case->case_id,
            'author_user_id' => $author->id,
            'author_name' => $author->full_name,
            'note' => $cleanText,
            'is_internal' => $isInternal,
            'created_at' => now(),
        ]);

        AuditLog::record(
            'case_note_added',
            'workflow_case',
            $case->case_id,
            [
                'note_id' => $note->id,
                'author' => $author->email,
                'is_internal' => $isInternal,
                'preview' => strlen($cleanText) > 100 ? (substr($cleanText, 0, 97) . '...') : $cleanText,
            ],
            $author->id
        );

        return $note;
    }
}


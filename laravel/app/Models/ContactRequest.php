<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ContactRequest extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'request_reference',
        'full_name',
        'email',
        'subject_name',
        'message',
        'ip_address',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public static function submitWithCase(array $validated, string $ipAddress): self
    {
        return DB::transaction(function () use ($validated, $ipAddress): self {
            $reference = 'CON-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

            $contactRequest = self::query()->create([
                'request_reference' => $reference,
                'full_name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'subject_name' => $validated['subject'],
                'message' => $validated['message'],
                'ip_address' => $ipAddress,
                'status' => 'new',
                'submitted_at' => now(),
            ]);

            $commDept = Department::query()->where('slug', 'communications')->first();
            if ($commDept) {
                WorkflowCase::query()->create([
                    'case_id' => 'REQ-' . $reference,
                    'department_id' => $commDept->id,
                    'title' => 'Public Inquiry: ' . $contactRequest->subject_name,
                    'requester_type' => 'Visitor',
                    'status' => 'New',
                    'stage' => 'Submitted',
                    'priority' => 'Normal',
                    'confidentiality' => 'standard',
                    'source_type' => 'contact_request',
                    'source_id' => (string) $contactRequest->id,
                ]);
            }

            AuditLog::record('contact_request_submitted', 'contact_request', $reference, [
                'subject' => $contactRequest->subject_name,
            ]);

            return $contactRequest;
        });
    }
}

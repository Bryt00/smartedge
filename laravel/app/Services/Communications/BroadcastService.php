<?php

declare(strict_types=1);

namespace App\Services\Communications;

use App\Models\AuditLog;
use App\Models\BroadcastAcknowledgment;
use App\Models\BroadcastAnnouncement;
use App\Models\Notification;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BroadcastService
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway
    ) {}

    /**
     * Create and dispatch a broadcast announcement to targeted users via in-app portal feed and optional SMS.
     *
     * @param  array{
     *     title: string,
     *     body: string,
     *     target_audience: 'all'|'program'|'cohort'|'staff',
     *     target_program_id?: int|string|null,
     *     target_cohort?: string|null,
     *     priority?: 'normal'|'urgent'|'critical',
     *     send_email?: bool,
     *     send_sms?: bool,
     *     expires_at?: string|null
     * }  $data
     */
    public function createBroadcast(array $data, User $author): BroadcastAnnouncement
    {
        $priority = $data['priority'] ?? 'normal';
        $sendSms = (bool) ($data['send_sms'] ?? false);
        $phoneMap = [];

        $announcement = DB::transaction(function () use ($data, $author, $priority, $sendSms, &$phoneMap): BroadcastAnnouncement {
            $sendEmail = (bool) ($data['send_email'] ?? false);
            $targetAudience = $data['target_audience'] ?? 'all';

            $targetProgramId = ! empty($data['target_program_id']) ? (int) $data['target_program_id'] : null;
            $targetCohort = ! empty($data['target_cohort']) ? trim((string) $data['target_cohort']) : null;

            $announcement = BroadcastAnnouncement::query()->create([
                'author_user_id' => $author->id,
                'title' => trim($data['title']),
                'body' => trim($data['body']),
                'target_audience' => $targetAudience,
                'target_program_id' => $targetProgramId,
                'target_cohort' => $targetCohort,
                'priority' => $priority,
                'send_email' => $sendEmail,
                'send_sms' => $sendSms,
                'expires_at' => ! empty($data['expires_at']) ? $data['expires_at'] : null,
                'is_active' => true,
            ]);

            // Determine recipient users based on audience
            $recipientUserIds = $this->resolveRecipientUserIds($targetAudience, $targetProgramId, $targetCohort);

            // Fetch recipient phones if SMS requested
            if ($sendSms && $recipientUserIds !== []) {
                $phoneMap = StudentProfile::query()
                    ->whereIn('user_id', $recipientUserIds)
                    ->whereNotNull('phone')
                    ->pluck('phone', 'user_id')
                    ->all();
            }

            $badgeLabel = match ($priority) {
                'critical' => 'CRITICAL ALERT',
                'urgent' => 'URGENT NOTICE',
                default => 'ANNOUNCEMENT',
            };

            $subjectName = "[{$badgeLabel}] {$announcement->title}";
            $now = now();

            // 1. Bulk insert in-app portal notifications in chunks
            $portalNotifications = [];
            foreach ($recipientUserIds as $recipientId) {
                $portalNotifications[] = [
                    'user_id' => $recipientId,
                    'channel' => 'portal',
                    'subject_name' => substr($subjectName, 0, 180),
                    'message' => $announcement->body,
                    'status' => 'sent',
                    'created_at' => $now,
                    'sent_at' => $now,
                ];
            }

            foreach (array_chunk($portalNotifications, 100) as $chunk) {
                Notification::query()->insert($chunk);
            }

            // 2. Record Immutable Audit Trail
            AuditLog::record(
                'broadcast_announcement_created',
                'broadcast_announcement',
                (string) $announcement->id,
                [
                    'title' => $announcement->title,
                    'target_audience' => $targetAudience,
                    'target_program_id' => $targetProgramId,
                    'target_cohort' => $targetCohort,
                    'priority' => $priority,
                    'recipient_count' => count($recipientUserIds),
                    'send_sms' => $sendSms,
                ],
                $author->id
            );

            return $announcement;
        });

        // 3. Dispatch SMS outside database transaction to prevent locking worker connections
        if ($sendSms && ! empty($phoneMap)) {
            $now = now();
            $badgeLabel = match ($priority) {
                'critical' => 'CRITICAL ALERT',
                'urgent' => 'URGENT NOTICE',
                default => 'ANNOUNCEMENT',
            };

            $smsNotifications = [];
            foreach ($phoneMap as $recipientId => $recipientPhone) {
                try {
                    $shortBody = strlen($announcement->body) > 100 ? (substr($announcement->body, 0, 97) . '...') : $announcement->body;
                    $smsText = "SmartEdge Alert [{$badgeLabel}]: {$announcement->title} - {$shortBody}";
                    $smsResult = $this->smsGateway->send((string) $recipientPhone, $smsText);

                    $smsNotifications[] = [
                        'user_id' => $recipientId,
                        'channel' => 'sms',
                        'subject_name' => substr("SMS: {$announcement->title}", 0, 180),
                        'message' => $smsText,
                        'status' => $smsResult['success'] ? 'sent' : 'failed',
                        'created_at' => $now,
                        'sent_at' => $smsResult['success'] ? $now : null,
                    ];
                } catch (Throwable $e) {
                    report($e);
                }
            }

            if (! empty($smsNotifications)) {
                foreach (array_chunk($smsNotifications, 100) as $chunk) {
                    Notification::query()->insert($chunk);
                }
            }
        }

        return $announcement;
    }

    /**
     * Resolve active, non-expired, and non-dismissed announcements applicable to a user.
     *
     * @return Collection<int, BroadcastAnnouncement>
     */
    public function getActiveAnnouncementsForUser(User $user): Collection
    {
        $query = BroadcastAnnouncement::query()
            ->with(['author', 'targetProgram'])
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->whereDoesntHave('acknowledgments', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            });

        $isStaff = $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
            'finance_officer',
            'department_head',
            'instructor',
            'support_staff',
        ]);

        $studentProfile = StudentProfile::query()
            ->forUser($user)
            ->first();

        $query->where(function ($q) use ($isStaff, $studentProfile): void {
            // Everyone gets sitewide 'all'
            $q->where('target_audience', 'all');

            // Staff gets 'staff'
            if ($isStaff) {
                $q->orWhere('target_audience', 'staff');
            }

            // Student gets program or cohort matches
            if ($studentProfile) {
                if ($studentProfile->program_name) {
                    $programId = Program::query()
                        ->where('name', $studentProfile->program_name)
                        ->value('id');

                    $q->orWhere(function ($sub) use ($programId): void {
                        $sub->where('target_audience', 'program');
                        if ($programId) {
                            $sub->where('target_program_id', $programId);
                        }
                    });
                }

                if ($studentProfile->cohort) {
                    $q->orWhere(function ($sub) use ($studentProfile): void {
                        $sub->where('target_audience', 'cohort')
                            ->where('target_cohort', $studentProfile->cohort);
                    });
                }
            }
        });

        // Priority sorting: critical > urgent > normal, then latest first
        return $query->orderByRaw("
            CASE priority
                WHEN 'critical' THEN 1
                WHEN 'urgent' THEN 2
                ELSE 3
            END ASC
        ")->orderByDesc('created_at')->get();
    }

    /**
     * Mark an announcement as dismissed/acknowledged by a user.
     */
    public function dismissAnnouncement(BroadcastAnnouncement $announcement, User $user): void
    {
        BroadcastAcknowledgment::query()->firstOrCreate([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
        ], [
            'acknowledged_at' => now(),
        ]);
    }

    /**
     * Archive or cancel an active announcement.
     */
    public function archiveAnnouncement(BroadcastAnnouncement $announcement, User $actor): void
    {
        $announcement->update(['is_active' => false]);

        AuditLog::record(
            'broadcast_announcement_archived',
            'broadcast_announcement',
            (string) $announcement->id,
            [
                'title' => $announcement->title,
                'archived_by' => $actor->email,
            ],
            $actor->id
        );
    }

    /**
     * Resolve targeted user IDs based on audience filters.
     *
     * @return array<int>
     */
    private function resolveRecipientUserIds(string $audience, ?int $programId, ?string $cohort): array
    {
        return match ($audience) {
            'staff' => User::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                    'super_admin',
                    'academy_director',
                    'admissions_leadership',
                    'department_lead',
                    'finance',
                    'department_officer',
                    'instructor',
                ]))
                ->pluck('id')
                ->all(),

            'program' => $programId !== null
                ? StudentProfile::query()
                    ->whereNotNull('user_id')
                    ->where(function ($q) use ($programId): void {
                        $programName = Program::query()->where('id', $programId)->value('name');
                        if ($programName) {
                            $q->where('program_name', $programName);
                        } else {
                            $q->whereRaw('1 = 0');
                        }
                    })
                    ->pluck('user_id')
                    ->all()
                : [],

            'cohort' => ! empty($cohort)
                ? StudentProfile::query()
                    ->whereNotNull('user_id')
                    ->where('cohort', $cohort)
                    ->pluck('user_id')
                    ->all()
                : [],

            default => User::query()
                ->where('status', 'active')
                ->pluck('id')
                ->all(),
        };
    }
}

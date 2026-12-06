<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ApplicantAdmitted;
use App\Models\Notification;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Throwable;

class SendAdmissionOfferSms implements ShouldQueueAfterCommit
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway
    ) {}

    public function handle(ApplicantAdmitted $event): void
    {
        $phone = $event->student->phone ?: $event->application->phone;
        if (! $phone) {
            return;
        }

        $program = $event->student->program_name ?: 'Selected Track';
        $matrixId = $event->student->student_number;
        $name = $event->student->first_name ?: 'Applicant';

        $portalUrl = rtrim((string) config('app.url', 'http://localhost:8000'), '/') . '/login';
        $message = "SmartEdge Academy: Congratulations {$name}! You are provisionally admitted to {$program}. Student Matrix ID: {$matrixId}. Access portal: {$portalUrl}";

        try {
            $result = $this->smsGateway->send((string) $phone, $message);

            Notification::query()->create([
                'user_id' => $event->student->user_id,
                'channel' => 'sms',
                'subject_name' => 'SMS: Provisional Admission Offer',
                'message' => $message,
                'status' => $result['success'] ? 'sent' : 'failed',
                'created_at' => now(),
                'sent_at' => $result['success'] ? now() : null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}

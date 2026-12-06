<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\SupportTicketSubmitted;
use App\Mail\SupportTicketAcknowledgementMail;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendSupportTicketAcknowledgement implements ShouldQueueAfterCommit
{
    public function handle(SupportTicketSubmitted $event): void
    {
        $student = $event->student;
        $recipient = trim((string) ($student->personal_email ?: $student->email));

        if ($recipient === '') {
            return;
        }

        $event->ticket->loadMissing('department');
        $mailable = new SupportTicketAcknowledgementMail($event->ticket, $student);

        $sent = false;

        try {
            Mail::to($recipient)->send($mailable);
            $sent = true;
        } catch (Throwable $e) {
            report($e);

            try {
                Mail::mailer('log')->to($recipient)->send($mailable);
                $sent = true;
            } catch (Throwable $fallbackException) {
                report($fallbackException);
            }
        }

        Notification::query()->create([
            'user_id' => $student->user_id,
            'channel' => 'email',
            'subject_name' => 'Ticket Acknowledgement ' . $event->ticket->case_id,
            'message' => 'We received your support ticket and routed it to the responsible department.',
            'status' => $sent ? 'sent' : 'failed',
            'created_at' => now(),
            'sent_at' => $sent ? now() : null,
        ]);
    }
}

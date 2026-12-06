<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ApplicantAdmitted;
use App\Mail\StudentAdmissionOfferMail;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAdmissionOfferEmail implements ShouldQueueAfterCommit
{
    public function handle(ApplicantAdmitted $event): void
    {
        $mailable = new StudentAdmissionOfferMail(
            $event->application,
            $event->student,
            $event->invoice,
            $event->student->temporary_password
        );

        // Deliver initial admission credentials to the applicant's personal email inbox
        $recipientEmail = trim((string) ($event->student->personal_email ?: $event->application->email ?: $event->student->email));
        $dispatched = false;

        try {
            Mail::to($recipientEmail)->send($mailable);
            $dispatched = true;
        } catch (Throwable $e) {
            report($e);
            try {
                Mail::mailer('log')->to($recipientEmail)->send($mailable);
                $dispatched = true;
            } catch (Throwable $fallbackException) {
                report($fallbackException);
            }
        }

        if ($dispatched) {
            $event->student->forceFill([
                'admission_notified_at' => now(),
            ])->save();
        }
    }
}

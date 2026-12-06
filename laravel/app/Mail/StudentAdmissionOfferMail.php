<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Application;
use App\Models\FinanceRecord;
use App\Models\StudentProfile;
use App\Services\Admissions\AdmissionLetterService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Throwable;

class StudentAdmissionOfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application $application,
        public StudentProfile $student,
        public ?FinanceRecord $finance,
        public ?string $temporaryPassword = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Congratulations! Official Admission to SmartEdge Tech Academy [' . $this->student->student_number . ']',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admission-offer',
        );
    }

    /**
     * Attach the personalized Official Admission Letter (.pdf or .docx) directly to the email
     * in addition to unlocking it on the Applicant & Student Portals.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        try {
            $resp = app(AdmissionLetterService::class)->buildDownloadResponse(
                $this->application,
                $this->student,
                $this->finance
            );

            $content = (string) $resp->getContent();
            if ($content === '') {
                return [];
            }

            $mime = (string) ($resp->headers->get('Content-Type') ?: 'application/pdf');
            $ext = str_contains($mime, 'wordprocessingml') ? 'docx' : 'pdf';
            $safeIndex = preg_replace('/[^A-Za-z0-9\-_]/', '_', $this->student->student_number) ?: 'Student';
            $filename = "SmartEdge_Admission_Letter_{$safeIndex}.{$ext}";

            return [
                Attachment::fromData(static fn (): string => $content, $filename)->withMime($mime),
            ];
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }
}

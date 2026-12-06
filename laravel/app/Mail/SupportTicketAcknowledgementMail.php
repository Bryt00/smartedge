<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\StudentProfile;
use App\Models\WorkflowCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportTicketAcknowledgementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public WorkflowCase $ticket,
        public StudentProfile $student
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Support Ticket ' . $this->ticket->case_id . ' Received — SmartEdge Tech Academy',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.support-ticket-acknowledgement',
        );
    }
}

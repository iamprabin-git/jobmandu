<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewMessageMail extends Mailable
{
    public function __construct(
        public string $senderName,
        public string $jobTitle,
        public string $messageBody,
        public string $senderType,
    ) {}

    public function envelope(): Envelope
    {
        $from = $this->senderType === 'company' ? 'an employer' : 'a job seeker';

        return new Envelope(
            subject: "New message from {$this->senderName} - JobMandu",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-message',
        );
    }
}

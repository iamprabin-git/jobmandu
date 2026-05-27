<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UserVerificationMail extends Mailable
{

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your JobMandu account',
        );
    }

    public function content(): Content
    {
        $frontendUrl = rtrim(config('app.frontend_url'), '/');
        $verifyUrl = $frontendUrl.'/verify-email?token='.$this->user->verification_token;

        return new Content(
            markdown: 'mail.user-verification',
            with: [
                'name' => $this->user->name,
                'verifyUrl' => $verifyUrl,
            ],
        );
    }
}

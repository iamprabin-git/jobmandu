<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminNewRegistrationMail extends Mailable
{
    public function __construct(
        public User $registeredUser,
        public string $accountType,
        public ?string $companyName = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->accountType === 'company'
            ? "New Company Registration: {$this->companyName}"
            : "New Job Seeker Registration: {$this->registeredUser->name}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $adminUrl = rtrim(config('app.url'), '/').'/admin';

        return new Content(
            markdown: 'mail.admin-new-registration',
            with: [
                'userName' => $this->registeredUser->name,
                'userEmail' => $this->registeredUser->email,
                'accountType' => $this->accountType,
                'companyName' => $this->companyName,
                'adminUrl' => $adminUrl,
            ],
        );
    }
}

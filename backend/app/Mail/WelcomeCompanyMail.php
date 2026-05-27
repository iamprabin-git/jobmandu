<?php

namespace App\Mail;

use App\Models\Company;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WelcomeCompanyMail extends Mailable
{
    public function __construct(
        public User $user,
        public Company $company,
        public string $plainPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to JobMandu — Your Company Account',
        );
    }

    public function content(): Content
    {
        $companyPanelUrl = rtrim(config('app.url'), '/').'/company/login';

        return new Content(
            markdown: 'mail.welcome-company',
            with: [
                'name' => $this->user->name,
                'email' => $this->user->email,
                'password' => $this->plainPassword,
                'companyName' => $this->company->name,
                'loginUrl' => $companyPanelUrl,
            ],
        );
    }
}

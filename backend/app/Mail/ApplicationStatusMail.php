<?php

namespace App\Mail;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationStatusMail extends Mailable
{
    public readonly string $applicantName;
    public readonly string $jobTitle;
    public readonly string $companyName;
    public readonly string $statusLabel;
    public readonly string $statusKey;

    public function __construct(
        public Application $application,
        public ?string $customMessage = null,
    ) {
        $this->applicantName = $application->applicant_name ?? $application->user?->name ?? 'Applicant';
        $this->jobTitle = $application->jobPosting?->title ?? 'the position';
        $this->companyName = $application->jobPosting?->company?->name ?? 'the company';
        $this->statusLabel = ucfirst($application->status->value);
        $this->statusKey = $application->status->value;
    }

    public function envelope(): Envelope
    {
        $subjectMap = [
            'reviewed' => "Your application for {$this->jobTitle} is under review",
            'shortlisted' => "Congratulations! You've been shortlisted for {$this->jobTitle}",
            'interview' => "Interview Invitation — {$this->jobTitle} at {$this->companyName}",
            'offered' => "Job Offer — {$this->jobTitle} at {$this->companyName}",
            'hired' => "Welcome aboard! You've been hired for {$this->jobTitle}",
            'rejected' => "Update on your application for {$this->jobTitle}",
        ];

        $subject = $subjectMap[$this->statusKey] ?? "Application Update — {$this->jobTitle}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $frontendUrl = rtrim(config('app.frontend_url', 'http://localhost:3000'), '/');

        return new Content(
            markdown: 'mail.application-status',
            with: [
                'applicantName' => $this->applicantName,
                'jobTitle' => $this->jobTitle,
                'companyName' => $this->companyName,
                'statusLabel' => $this->statusLabel,
                'statusKey' => $this->statusKey,
                'customMessage' => $this->customMessage,
                'interviewDate' => $this->application->interview_date?->format('l, F j, Y \a\t g:i A'),
                'interviewLocation' => $this->application->interview_location,
                'rejectionReason' => $this->application->rejection_reason,
                'dashboardUrl' => $frontendUrl . '/dashboard/applications',
            ],
        );
    }
}

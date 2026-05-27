<?php

namespace App\Notifications\JobSeeker;

use App\Models\Application;
use Illuminate\Notifications\Notification;

class ApplicationUpdate extends Notification
{
    public function __construct(
        private Application $application,
        private string $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $jobTitle = $this->application->jobPosting?->title ?? 'a position';
        $company = $this->application->jobPosting?->company?->name ?? 'the company';
        $statusLabel = ucfirst($this->newStatus);

        $messages = [
            'reviewed' => "Your application for {$jobTitle} at {$company} is being reviewed.",
            'shortlisted' => "You've been shortlisted for {$jobTitle} at {$company}!",
            'interview' => "Interview scheduled for {$jobTitle} at {$company}.",
            'offered' => "You received a job offer for {$jobTitle} at {$company}!",
            'hired' => "Congratulations! You've been hired for {$jobTitle} at {$company}!",
            'rejected' => "Update on your application for {$jobTitle} at {$company}.",
        ];

        $icons = [
            'reviewed' => ['icon' => 'eye', 'color' => 'blue'],
            'shortlisted' => ['icon' => 'star', 'color' => 'indigo'],
            'interview' => ['icon' => 'calendar', 'color' => 'amber'],
            'offered' => ['icon' => 'gift', 'color' => 'emerald'],
            'hired' => ['icon' => 'check-circle', 'color' => 'green'],
            'rejected' => ['icon' => 'x-circle', 'color' => 'red'],
        ];

        return [
            'title' => "Application {$statusLabel}",
            'body' => $messages[$this->newStatus] ?? "Your application status changed to {$statusLabel}.",
            'status' => $this->newStatus,
            'icon' => $icons[$this->newStatus]['icon'] ?? 'bell',
            'color' => $icons[$this->newStatus]['color'] ?? 'gray',
            'application_id' => $this->application->id,
            'job_slug' => $this->application->jobPosting?->slug,
            'job_title' => $jobTitle,
            'company' => $company,
        ];
    }
}

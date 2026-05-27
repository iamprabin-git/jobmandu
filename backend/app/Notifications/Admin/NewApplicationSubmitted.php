<?php

namespace App\Notifications\Admin;

use App\Models\Application;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class NewApplicationSubmitted extends Notification
{
    public function __construct(private Application $application) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $applicantName = $this->application->applicant_name ?? $this->application->user?->name ?? 'Someone';
        $jobTitle = $this->application->jobPosting?->title ?? 'a position';
        $company = $this->application->jobPosting?->company?->name ?? 'Unknown';

        return FilamentNotification::make()
            ->title('New Job Application')
            ->body("**{$applicantName}** applied for **{$jobTitle}** at {$company}.")
            ->icon('heroicon-o-document-text')
            ->iconColor('info')
            ->getDatabaseMessage();
    }
}

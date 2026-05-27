<?php

namespace App\Notifications;

use App\Models\Application;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class NewApplicationReceived extends Notification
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

        return FilamentNotification::make()
            ->title('New Application Received')
            ->body("{$applicantName} applied for **{$jobTitle}**")
            ->icon('heroicon-o-document-text')
            ->iconColor('primary')
            ->getDatabaseMessage();
    }
}

<?php

namespace App\Notifications;

use App\Models\Application;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class InterviewScheduled extends Notification
{
    public function __construct(private Application $application) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $applicantName = $this->application->applicant_name ?? $this->application->user?->name ?? 'Applicant';
        $jobTitle = $this->application->jobPosting?->title ?? 'a position';
        $date = $this->application->interview_date?->format('M d, Y h:i A') ?? 'TBD';
        $location = $this->application->interview_location ?? '';

        $body = "Interview with {$applicantName} for **{$jobTitle}** on {$date}";
        if ($location) {
            $body .= " at {$location}";
        }

        return FilamentNotification::make()
            ->title('Interview Scheduled')
            ->body($body)
            ->icon('heroicon-o-calendar-days')
            ->iconColor('info')
            ->getDatabaseMessage();
    }
}

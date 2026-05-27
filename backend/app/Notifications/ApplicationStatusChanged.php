<?php

namespace App\Notifications;

use App\Models\Application;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    public function __construct(
        private Application $application,
        private string $oldStatus,
        private string $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $applicantName = $this->application->applicant_name ?? $this->application->user?->name ?? 'Applicant';
        $jobTitle = $this->application->jobPosting?->title ?? 'a position';
        $statusLabel = ucfirst($this->newStatus);

        $iconMap = [
            'reviewed' => ['heroicon-o-eye', 'info'],
            'shortlisted' => ['heroicon-o-star', 'warning'],
            'interview' => ['heroicon-o-calendar', 'info'],
            'offered' => ['heroicon-o-gift', 'success'],
            'hired' => ['heroicon-o-check-circle', 'success'],
            'rejected' => ['heroicon-o-x-circle', 'danger'],
            'withdrawn' => ['heroicon-o-arrow-uturn-left', 'gray'],
        ];

        [$icon, $color] = $iconMap[$this->newStatus] ?? ['heroicon-o-bell', 'primary'];

        return FilamentNotification::make()
            ->title("Application {$statusLabel}")
            ->body("{$applicantName}'s application for **{$jobTitle}** moved to {$statusLabel}")
            ->icon($icon)
            ->iconColor($color)
            ->getDatabaseMessage();
    }
}

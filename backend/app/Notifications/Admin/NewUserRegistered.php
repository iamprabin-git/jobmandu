<?php

namespace App\Notifications\Admin;

use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class NewUserRegistered extends Notification
{
    public function __construct(private User $registeredUser, private string $type = 'job_seeker') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isCompany = $this->type === 'company';
        $name = $this->registeredUser->name;
        $label = $isCompany ? 'company' : 'job seeker';

        return FilamentNotification::make()
            ->title("New {$label} registered")
            ->body("**{$name}** ({$this->registeredUser->email}) registered as a {$label}.")
            ->icon($isCompany ? 'heroicon-o-building-office' : 'heroicon-o-user-plus')
            ->iconColor($isCompany ? 'warning' : 'success')
            ->getDatabaseMessage();
    }
}

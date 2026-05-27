<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Mail\ApplicationStatusMail;
use App\Models\Application;
use App\Notifications\ApplicationStatusChanged;
use App\Notifications\InterviewScheduled;
use App\Notifications\JobSeeker\ApplicationUpdate;
use Illuminate\Support\Facades\Mail;

class ApplicationCrmService
{
    private const EMAIL_STATUSES = [
        'reviewed',
        'shortlisted',
        'interview',
        'offered',
        'hired',
        'rejected',
    ];

    public static function transitionStatus(
        Application $application,
        ApplicationStatus $newStatus,
        ?string $customMessage = null,
        ?string $interviewDate = null,
        ?string $interviewLocation = null,
        ?string $rejectionReason = null,
        ?string $companyNotes = null,
    ): void {
        $updateData = [
            'status' => $newStatus,
            'status_changed_at' => now(),
            'status_changed_by' => auth()->user()?->name ?? 'System',
        ];

        if ($interviewDate !== null) {
            $updateData['interview_date'] = $interviewDate;
        }
        if ($interviewLocation !== null) {
            $updateData['interview_location'] = $interviewLocation;
        }
        if ($rejectionReason !== null) {
            $updateData['rejection_reason'] = $rejectionReason;
        }
        if ($companyNotes !== null) {
            $updateData['company_notes'] = $companyNotes;
        }

        $oldStatusValue = $application->status->value;

        $application->update($updateData);
        $application->refresh();

        $application->loadMissing(['jobPosting.company.user']);
        $companyUser = $application->jobPosting?->company?->user;

        if ($companyUser) {
            try {
                $companyUser->notify(new ApplicationStatusChanged($application, $oldStatusValue, $newStatus->value));

                if ($newStatus === ApplicationStatus::Interview && $interviewDate) {
                    $companyUser->notify(new InterviewScheduled($application));
                }
            } catch (\Throwable $e) {
                \Log::error('Failed to send status change notification: '.$e->getMessage());
            }
        }

        $application->loadMissing('user');
        $applicantUser = $application->user;
        if ($applicantUser) {
            try {
                $applicantUser->notify(new ApplicationUpdate($application, $newStatus->value));
            } catch (\Throwable $e) {
                \Log::error('Failed to send job seeker notification: '.$e->getMessage());
            }
        }

        if (in_array($newStatus->value, self::EMAIL_STATUSES)) {
            self::sendStatusEmail($application, $customMessage);
        }
    }

    public static function sendStatusEmail(Application $application, ?string $customMessage = null): void
    {
        $application->loadMissing(['jobPosting.company', 'user']);

        $email = $application->applicant_email ?? $application->user?->email;

        if (! $email) {
            \Log::warning('Cannot send application status email: no email address', [
                'application_id' => $application->id,
            ]);

            return;
        }

        try {
            Mail::to($email)->send(new ApplicationStatusMail($application, $customMessage));

            \Log::info('Application status email sent', [
                'application_id' => $application->id,
                'status' => $application->status->value,
                'to' => $email,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Failed to send application status email', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);
            report($e);
        }
    }
}

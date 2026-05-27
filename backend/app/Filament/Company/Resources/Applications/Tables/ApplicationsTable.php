<?php

namespace App\Filament\Company\Resources\Applications\Tables;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\ApplicationCrmService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('jobPosting.title')
                    ->label('Job')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                TextColumn::make('applicant_name')
                    ->label('Applicant')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Application $record): ?string => $record->applicant_phone),
                TextColumn::make('applicant_email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-envelope'),
                IconColumn::make('verified_profile')
                    ->label('Verified')
                    ->state(fn (Application $record): bool => $record->user?->hasVerifiedEmail() && $record->user?->hasCompleteProfile())
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ApplicationStatus $state): string => match ($state) {
                        ApplicationStatus::Pending => 'gray',
                        ApplicationStatus::Reviewed => 'info',
                        ApplicationStatus::Shortlisted => 'primary',
                        ApplicationStatus::Interview => 'warning',
                        ApplicationStatus::Offered => 'success',
                        ApplicationStatus::Hired => 'success',
                        ApplicationStatus::Rejected => 'danger',
                        ApplicationStatus::Withdrawn => 'gray',
                    }),
                TextColumn::make('status_changed_at')
                    ->label('Last Update')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Applied')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ApplicationStatus::cases())->mapWithKeys(
                        fn (ApplicationStatus $s) => [$s->value => ucfirst($s->value)]
                    ))
                    ->multiple(),
                SelectFilter::make('job')
                    ->relationship('jobPosting', 'title'),
            ])
            ->recordActions([
                Action::make('review')
                    ->label('Mark Reviewed')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->visible(fn (Application $record): bool => $record->status === ApplicationStatus::Pending)
                    ->form([
                        Textarea::make('message')
                            ->label('Message to applicant (optional)')
                            ->placeholder('Add a personal note that will be included in the email...')
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Reviewed,
                            customMessage: $data['message'] ?? null,
                        );
                        Notification::make()->title('Application marked as reviewed — email sent')->success()->send();
                    }),

                Action::make('shortlist')
                    ->label('Shortlist')
                    ->icon('heroicon-o-star')
                    ->color('primary')
                    ->visible(fn (Application $record): bool => in_array($record->status, [
                        ApplicationStatus::Pending,
                        ApplicationStatus::Reviewed,
                    ]))
                    ->form([
                        Textarea::make('message')
                            ->label('Message to applicant (optional)')
                            ->placeholder('Congratulate them or share next steps...')
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Shortlisted,
                            customMessage: $data['message'] ?? null,
                        );
                        Notification::make()->title('Applicant shortlisted — email sent')->success()->send();
                    }),

                Action::make('interview')
                    ->label('Schedule Interview')
                    ->icon('heroicon-o-calendar-days')
                    ->color('warning')
                    ->visible(fn (Application $record): bool => in_array($record->status, [
                        ApplicationStatus::Reviewed,
                        ApplicationStatus::Shortlisted,
                    ]))
                    ->form([
                        DateTimePicker::make('interview_date')
                            ->label('Interview Date & Time')
                            ->required()
                            ->native(false)
                            ->minDate(now()),
                        TextInput::make('interview_location')
                            ->label('Location / Meeting Link')
                            ->placeholder('e.g. Office address, Zoom link, Google Meet URL...')
                            ->required(),
                        Textarea::make('message')
                            ->label('Additional message (optional)')
                            ->placeholder('Share any preparation tips or documents to bring...')
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Interview,
                            customMessage: $data['message'] ?? null,
                            interviewDate: $data['interview_date'],
                            interviewLocation: $data['interview_location'],
                        );
                        Notification::make()->title('Interview scheduled — email sent to applicant')->success()->send();
                    }),

                Action::make('offer')
                    ->label('Send Offer')
                    ->icon('heroicon-o-gift')
                    ->color('success')
                    ->visible(fn (Application $record): bool => in_array($record->status, [
                        ApplicationStatus::Shortlisted,
                        ApplicationStatus::Interview,
                    ]))
                    ->form([
                        Textarea::make('message')
                            ->label('Offer details / message')
                            ->placeholder('Share salary, benefits, start date, or any other offer details...')
                            ->rows(4),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Offered,
                            customMessage: $data['message'] ?? null,
                        );
                        Notification::make()->title('Job offer sent — email sent to applicant')->success()->send();
                    }),

                Action::make('hire')
                    ->label('Confirm Hire')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Application $record): bool => $record->status === ApplicationStatus::Offered)
                    ->form([
                        Textarea::make('message')
                            ->label('Welcome message (optional)')
                            ->placeholder('Share start date, onboarding details...')
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Hired,
                            customMessage: $data['message'] ?? null,
                        );
                        Notification::make()->title('Applicant hired — welcome email sent')->success()->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Application $record): bool => ! in_array($record->status, [
                        ApplicationStatus::Hired,
                        ApplicationStatus::Rejected,
                        ApplicationStatus::Withdrawn,
                    ]))
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Reason (shown to applicant)')
                            ->placeholder('Provide constructive feedback...')
                            ->rows(3),
                        Textarea::make('message')
                            ->label('Additional message (optional)')
                            ->rows(2),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record,
                            ApplicationStatus::Rejected,
                            customMessage: $data['message'] ?? null,
                            rejectionReason: $data['rejection_reason'] ?? null,
                        );
                        Notification::make()->title('Applicant rejected — notification sent')->warning()->send();
                    }),

                Action::make('add_note')
                    ->label('Add Note')
                    ->icon('heroicon-o-pencil-square')
                    ->color('gray')
                    ->form([
                        Textarea::make('company_notes')
                            ->label('Internal Notes')
                            ->default(fn (Application $record): ?string => $record->company_notes)
                            ->placeholder('Private notes visible only to your team...')
                            ->rows(4),
                    ])
                    ->action(function (Application $record, array $data): void {
                        $record->update(['company_notes' => $data['company_notes']]);
                        Notification::make()->title('Notes saved')->success()->send();
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_reject')
                        ->label('Reject Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->form([
                            Textarea::make('rejection_reason')
                                ->label('Reason (shown to all selected applicants)')
                                ->rows(3),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(function (Application $record) use ($data): void {
                                if (in_array($record->status, [ApplicationStatus::Hired, ApplicationStatus::Rejected, ApplicationStatus::Withdrawn])) {
                                    return;
                                }
                                ApplicationCrmService::transitionStatus(
                                    $record,
                                    ApplicationStatus::Rejected,
                                    rejectionReason: $data['rejection_reason'] ?? null,
                                );
                            });
                            Notification::make()->title(count($records) . ' applicant(s) rejected — emails sent')->warning()->send();
                        }),

                    BulkAction::make('bulk_shortlist')
                        ->label('Shortlist Selected')
                        ->icon('heroicon-o-star')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $count = 0;
                            $records->each(function (Application $record) use (&$count): void {
                                if (! in_array($record->status, [ApplicationStatus::Pending, ApplicationStatus::Reviewed])) {
                                    return;
                                }
                                ApplicationCrmService::transitionStatus($record, ApplicationStatus::Shortlisted);
                                $count++;
                            });
                            Notification::make()->title("{$count} applicant(s) shortlisted — emails sent")->success()->send();
                        }),
                ]),
            ]);
    }
}

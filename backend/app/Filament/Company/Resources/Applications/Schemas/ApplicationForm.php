<?php

namespace App\Filament\Company\Resources\Applications\Schemas;

use App\Enums\ApplicationStatus;
use App\Services\ApplicationCrmService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Applicant Information')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        Placeholder::make('applicant_name_display')
                            ->label('Full Name')
                            ->content(fn ($record) => $record?->applicant_name ?? $record?->user?->name ?? '—'),
                        Placeholder::make('applicant_email_display')
                            ->label('Email')
                            ->content(fn ($record) => $record?->applicant_email ?? $record?->user?->email ?? '—'),
                        Placeholder::make('applicant_phone_display')
                            ->label('Phone')
                            ->content(fn ($record) => $record?->applicant_phone ?? $record?->user?->phone ?? 'Not provided'),
                        Placeholder::make('applicant_headline')
                            ->label('Headline')
                            ->content(fn ($record) => $record?->user?->headline ?? '—'),
                        Placeholder::make('applicant_skills')
                            ->label('Skills')
                            ->content(function ($record) {
                                $skills = $record?->user?->skills ?? [];

                                return count($skills) > 0 ? implode(', ', $skills) : 'None listed';
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Application Details')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Placeholder::make('job_title')
                            ->label('Applied for')
                            ->content(fn ($record) => $record?->jobPosting?->title ?? '—'),
                        Placeholder::make('applied_date')
                            ->label('Applied on')
                            ->content(fn ($record) => $record?->created_at?->format('M d, Y \a\t g:i A') ?? '—'),
                        Textarea::make('cover_letter')
                            ->disabled()
                            ->columnSpanFull()
                            ->rows(4),
                        Placeholder::make('resume_link')
                            ->label('Resume')
                            ->content(fn ($record) => $record?->resume_path
                                ? '<a href="'.asset('storage/'.$record->resume_path).'" target="_blank" class="text-primary-600 underline font-medium">📄 Download Resume</a>'
                                : 'Not uploaded')
                            ->html(),
                    ]),

                Section::make('Status & Decision')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->options(collect(ApplicationStatus::cases())->mapWithKeys(
                                fn (ApplicationStatus $s) => [$s->value => ucfirst($s->value)]
                            ))
                            ->required()
                            ->live(),
                        Placeholder::make('status_changed_info')
                            ->label('Last changed')
                            ->content(fn ($record) => $record?->status_changed_at
                                ? $record->status_changed_at->format('M d, Y g:i A') . ' by ' . ($record->status_changed_by ?? 'Unknown')
                                : 'Not changed yet'),
                        Textarea::make('rejection_reason')
                            ->label('Rejection Reason (visible to applicant)')
                            ->rows(3)
                            ->columnSpanFull()
                            ->visible(fn ($get) => $get('status') === 'rejected'),
                    ]),

                Section::make('Interview Details')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        DateTimePicker::make('interview_date')
                            ->label('Interview Date & Time')
                            ->native(false),
                        TextInput::make('interview_location')
                            ->label('Location / Meeting Link'),
                    ]),

                Section::make('Internal Notes')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Textarea::make('company_notes')
                            ->label('Private notes (not visible to applicant)')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

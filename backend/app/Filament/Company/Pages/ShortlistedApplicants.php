<?php

namespace App\Filament\Company\Pages;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\ApplicationCrmService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShortlistedApplicants extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;
    protected static ?string $navigationLabel = 'Shortlisted';
    protected static string|\UnitEnum|null $navigationGroup = 'CRM';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.company.pages.table-page';

    public static function getNavigationBadge(): ?string
    {
        $companyId = auth()->user()?->company?->id;
        if (! $companyId) {
            return null;
        }

        $count = Application::query()
            ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
            ->where('status', 'shortlisted')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->whereHas('jobPosting', fn (Builder $q) => $q->where('company_id', auth()->user()->company?->id))
                    ->where('status', 'shortlisted')
                    ->with(['jobPosting', 'user'])
                    ->latest()
            )
            ->columns([
                TextColumn::make('applicant_name')->label('Applicant')->searchable()
                    ->description(fn (Application $r): ?string => $r->applicant_email),
                TextColumn::make('applicant_phone')->label('Phone')->placeholder('—'),
                TextColumn::make('jobPosting.title')->label('Job')->searchable()->limit(25),
                TextColumn::make('created_at')->label('Applied')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('schedule_interview')
                    ->label('Schedule Interview')
                    ->icon('heroicon-o-calendar-days')
                    ->color('warning')
                    ->form([
                        DateTimePicker::make('interview_date')->label('Date & Time')->required()->native(false)->minDate(now()),
                        TextInput::make('interview_location')->label('Location / Meeting Link')->required(),
                        Textarea::make('message')->label('Message to applicant (optional)')->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record, ApplicationStatus::Interview,
                            customMessage: $data['message'] ?? null,
                            interviewDate: $data['interview_date'],
                            interviewLocation: $data['interview_location'],
                        );
                        Notification::make()->title('Interview scheduled — email sent')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')->label('Reason (shown to applicant)')->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record, ApplicationStatus::Rejected,
                            rejectionReason: $data['rejection_reason'] ?? null,
                        );
                        Notification::make()->title('Applicant rejected — email sent')->warning()->send();
                    }),
            ]);
    }
}

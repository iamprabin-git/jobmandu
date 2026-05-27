<?php

namespace App\Filament\Company\Pages;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\ApplicationCrmService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InterviewSchedule extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;
    protected static ?string $navigationLabel = 'Interviews';
    protected static string|\UnitEnum|null $navigationGroup = 'CRM';
    protected static ?int $navigationSort = 3;
    protected string $view = 'filament.company.pages.table-page';

    public static function getNavigationBadge(): ?string
    {
        $companyId = auth()->user()?->company?->id;
        if (! $companyId) {
            return null;
        }

        $count = Application::query()
            ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
            ->where('status', 'interview')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->whereHas('jobPosting', fn (Builder $q) => $q->where('company_id', auth()->user()->company?->id))
                    ->where('status', 'interview')
                    ->with(['jobPosting', 'user'])
                    ->orderBy('interview_date', 'asc')
            )
            ->columns([
                TextColumn::make('applicant_name')->label('Applicant')->searchable()
                    ->description(fn (Application $r): ?string => $r->applicant_email),
                TextColumn::make('applicant_phone')->label('Phone')->placeholder('—'),
                TextColumn::make('jobPosting.title')->label('Job')->limit(25),
                TextColumn::make('interview_date')->label('Interview Date')->dateTime()->sortable()
                    ->color(fn (Application $r): string => $r->interview_date?->isPast() ? 'danger' : 'warning'),
                TextColumn::make('interview_location')->label('Location')->limit(30)->placeholder('—'),
            ])
            ->recordActions([
                Action::make('send_offer')
                    ->label('Send Offer')
                    ->icon('heroicon-o-gift')
                    ->color('success')
                    ->form([
                        Textarea::make('message')->label('Offer details / message')->rows(4),
                    ])
                    ->action(function (Application $record, array $data): void {
                        ApplicationCrmService::transitionStatus(
                            $record, ApplicationStatus::Offered,
                            customMessage: $data['message'] ?? null,
                        );
                        Notification::make()->title('Offer sent — email sent')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')->label('Reason')->rows(3),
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

<?php

namespace App\Filament\Company\Widgets;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentApplicationsWidget extends TableWidget
{
    protected static ?string $heading = 'Recent Applications';
    protected int|string|array $columnSpan = 'full';

    public static function getSort(): int
    {
        return 5;
    }

    public function table(Table $table): Table
    {
        $companyId = auth()->user()->company?->id;

        return $table
            ->query(
                Application::query()
                    ->whereHas('jobPosting', fn (Builder $q) => $q->where('company_id', $companyId))
                    ->with(['jobPosting'])
                    ->latest()
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('applicant_name')
                    ->label('Applicant')
                    ->searchable()
                    ->description(fn (Application $r): ?string => $r->applicant_email),
                TextColumn::make('jobPosting.title')
                    ->label('Job')
                    ->limit(25),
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
                TextColumn::make('created_at')
                    ->label('Applied')
                    ->since()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestApplications extends TableWidget
{
    protected static ?string $heading = 'Latest Applications';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->with(['user', 'jobPosting.company'])
                    ->latest()
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label('Applicant')
                    ->icon('heroicon-m-user')
                    ->searchable(),

                TextColumn::make('user.email')
                    ->label('Email')
                    ->size('sm')
                    ->color('gray'),

                TextColumn::make('jobPosting.title')
                    ->label('Job')
                    ->limit(35)
                    ->tooltip(fn (Application $r): string => $r->jobPosting?->title ?? ''),

                TextColumn::make('jobPosting.company.name')
                    ->label('Company')
                    ->icon('heroicon-m-building-office-2')
                    ->size('sm'),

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
                    ->size('sm')
                    ->color('gray'),
            ])
            ->paginated(false);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingJobs extends TableWidget
{
    protected static ?string $heading = 'Pending Job Approvals';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                JobPosting::query()
                    ->where('status', JobPostingStatus::Pending)
                    ->with('company')
                    ->latest()
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Job Title')
                    ->icon('heroicon-m-briefcase')
                    ->searchable()
                    ->limit(40)
                    ->weight('bold'),

                TextColumn::make('company.name')
                    ->label('Company')
                    ->icon('heroicon-m-building-office-2'),

                TextColumn::make('location')
                    ->placeholder('Not specified')
                    ->size('sm'),

                TextColumn::make('employment_type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->size('sm'),

                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->since()
                    ->size('sm')
                    ->color('gray')
                    ->sortable(),
            ])
            ->actions([
                Action::make('review')
                    ->label('Review')
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(fn (JobPosting $record): string => route('filament.admin.resources.job-postings.edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No pending jobs')
            ->emptyStateDescription('All job listings have been reviewed.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false);
    }
}

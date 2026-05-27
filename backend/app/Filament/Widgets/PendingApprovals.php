<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingApprovals extends TableWidget
{
    protected static ?string $heading = 'Pending Company Approvals';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Company::query()
                    ->where('status', CompanyStatus::Pending)
                    ->with('owner')
                    ->latest()
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Company Name')
                    ->icon('heroicon-m-building-office-2')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->icon('heroicon-m-user'),

                TextColumn::make('owner.email')
                    ->label('Email')
                    ->size('sm')
                    ->color('gray'),

                TextColumn::make('industry')
                    ->placeholder('Not specified')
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
                    ->url(fn (Company $record): string => route('filament.admin.resources.companies.edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No pending companies')
            ->emptyStateDescription('All company registrations have been reviewed.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false);
    }
}

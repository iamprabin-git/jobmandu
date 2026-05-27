<?php

namespace App\Filament\Resources\Applications\Tables;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
                TextColumn::make('jobPosting.company.name')
                    ->label('Company')
                    ->searchable(),
                TextColumn::make('applicant_name')
                    ->label('Applicant')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Application $record): ?string => $record->applicant_phone),
                TextColumn::make('applicant_email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),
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
                        fn (ApplicationStatus $status) => [$status->value => ucfirst($status->value)]
                    ))
                    ->multiple(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\JobPostings\Tables;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JobPostingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (JobPostingStatus $state): string => match ($state) {
                        JobPostingStatus::Pending => 'warning',
                        JobPostingStatus::Published => 'success',
                        JobPostingStatus::Rejected => 'danger',
                        JobPostingStatus::Draft => 'gray',
                        JobPostingStatus::Closed => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(JobPostingStatus::cases())->mapWithKeys(
                        fn (JobPostingStatus $status) => [$status->value => ucfirst($status->value)]
                    )),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (JobPosting $record): bool => $record->isPendingApproval())
                    ->action(function (JobPosting $record): void {
                        $record->update([
                            'status' => JobPostingStatus::Published,
                            'published_at' => now(),
                            'approved_at' => now(),
                            'approved_by' => auth()->id(),
                            'rejection_reason' => null,
                        ]);
                        Notification::make()->title('Job approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (JobPosting $record): bool => $record->isPendingApproval())
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Reason')
                            ->required(),
                    ])
                    ->action(function (JobPosting $record, array $data): void {
                        $record->update([
                            'status' => JobPostingStatus::Rejected,
                            'rejection_reason' => $data['rejection_reason'],
                            'published_at' => null,
                        ]);
                        Notification::make()->title('Job rejected')->warning()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

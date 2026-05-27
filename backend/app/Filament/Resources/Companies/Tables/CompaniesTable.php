<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->searchable(),
                TextColumn::make('owner.email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (CompanyStatus $state): string => match ($state) {
                        CompanyStatus::Pending => 'warning',
                        CompanyStatus::Approved => 'success',
                        CompanyStatus::Rejected => 'danger',
                    }),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(CompanyStatus::cases())->mapWithKeys(
                        fn (CompanyStatus $status) => [$status->value => ucfirst($status->value)]
                    )),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Company $record): bool => $record->isPending())
                    ->action(function (Company $record): void {
                        $record->update([
                            'status' => CompanyStatus::Approved,
                            'verified_at' => now(),
                            'verified_by' => auth()->id(),
                            'rejection_reason' => null,
                        ]);

                        $record->owner()->update([
                            'role' => UserRole::Company,
                            'email_verified_at' => $record->owner->email_verified_at ?? now(),
                        ]);

                        Notification::make()
                            ->title('Company approved — owner role updated')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Company $record): bool => $record->isPending())
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Reason')
                            ->required(),
                    ])
                    ->action(function (Company $record, array $data): void {
                        $record->update([
                            'status' => CompanyStatus::Rejected,
                            'rejection_reason' => $data['rejection_reason'],
                            'verified_at' => null,
                            'verified_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Company rejected')
                            ->warning()
                            ->send();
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

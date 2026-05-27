<?php

namespace App\Filament\Resources\Enquiries\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Enums\EnquiryStatus;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('subject')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(EnquiryStatus::cases())->mapWithKeys(
                        fn (EnquiryStatus $s) => [$s->value => str_replace('_', ' ', ucfirst($s->value))]
                    )),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

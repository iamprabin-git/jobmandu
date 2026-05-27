<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Enums\CompanyStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('website')
                    ->url()
                    ->maxLength(255),
                Select::make('status')
                    ->options(collect(CompanyStatus::cases())->mapWithKeys(
                        fn (CompanyStatus $status) => [$status->value => ucfirst($status->value)]
                    ))
                    ->required(),
                Textarea::make('rejection_reason')
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('status') === CompanyStatus::Rejected->value),
            ]);
    }
}

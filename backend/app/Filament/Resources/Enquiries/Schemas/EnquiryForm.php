<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Enums\EnquiryStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->disabledOn('edit'),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->disabledOn('edit'),
                TextInput::make('phone')
                    ->tel()
                    ->default(null)
                    ->disabledOn('edit'),
                TextInput::make('subject')
                    ->default(null)
                    ->disabledOn('edit'),
                Textarea::make('message')
                    ->required()
                    ->columnSpanFull()
                    ->disabledOn('edit'),
                Select::make('status')
                    ->options(EnquiryStatus::class)
                    ->default('new')
                    ->required(),
                Textarea::make('admin_notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}

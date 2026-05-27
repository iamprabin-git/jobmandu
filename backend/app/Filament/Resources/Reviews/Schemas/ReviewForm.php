<?php

namespace App\Filament\Resources\Reviews\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('role_or_company')
                    ->label('Role or company'),
                Select::make('rating')
                    ->options([
                        5 => '5 stars',
                        4 => '4 stars',
                        3 => '3 stars',
                        2 => '2 stars',
                        1 => '1 star',
                    ])
                    ->default(5)
                    ->required(),
                Textarea::make('review_text')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
                FileUpload::make('avatar_path')
                    ->label('Avatar')
                    ->image()
                    ->directory('reviews')
                    ->disk('public'),
                Toggle::make('is_published')
                    ->default(false),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }
}

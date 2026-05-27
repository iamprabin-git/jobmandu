<?php

namespace App\Filament\Resources\SiteSettings\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiteSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Business identity')
                    ->schema([
                        TextInput::make('business_name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('tagline')
                            ->maxLength(255),
                        FileUpload::make('logo_path')
                            ->label('Logo')
                            ->image()
                            ->directory('site')
                            ->disk('public'),
                        FileUpload::make('favicon_path')
                            ->label('Favicon')
                            ->image()
                            ->directory('site')
                            ->disk('public'),
                    ])
                    ->columns(2),
                Section::make('Contact details')
                    ->schema([
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('website')
                            ->url()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->maxLength(100),
                        TextInput::make('postcode')
                            ->maxLength(20),
                        TextInput::make('country')
                            ->default('United Kingdom')
                            ->maxLength(100),
                    ])
                    ->columns(2),
                Section::make('Footer & social')
                    ->schema([
                        Textarea::make('footer_about')
                            ->rows(4)
                            ->columnSpanFull(),
                        Repeater::make('social_links')
                            ->schema([
                                TextInput::make('label')
                                    ->required(),
                                TextInput::make('url')
                                    ->url()
                                    ->required(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

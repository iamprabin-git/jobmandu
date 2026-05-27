<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Enums\ApplicationStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('job_posting_id')
                    ->relationship('jobPosting', 'title')
                    ->disabled(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->disabled(),
                Textarea::make('cover_letter')
                    ->disabled()
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(collect(ApplicationStatus::cases())->mapWithKeys(
                        fn (ApplicationStatus $status) => [$status->value => ucfirst($status->value)]
                    ))
                    ->required(),
            ]);
    }
}

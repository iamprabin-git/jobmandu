<?php

namespace App\Filament\Company\Pages;

use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CompanyProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;
    protected static ?string $navigationLabel = 'Company Profile';
    protected static string|\UnitEnum|null $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.company.pages.company-profile';

    public ?array $data = [];

    public function mount(): void
    {
        $company = auth()->user()->company;
        $data = $company?->toArray() ?? [];

        $this->form->fill($data);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Placeholder::make('company_status')
                    ->label('Status')
                    ->content(function () {
                        $status = auth()->user()->company?->status?->value ?? 'unknown';
                        $color = match ($status) {
                            'approved' => 'success',
                            'pending' => 'warning',
                            'rejected' => 'danger',
                            default => 'gray',
                        };

                        return '<span class="fi-badge fi-color-'.$color.' inline-flex items-center gap-x-1 rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset">'.ucfirst($status).'</span>';
                    })
                    ->html(),
                TextInput::make('name')
                    ->label('Company Name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('About Company')
                    ->rows(4)
                    ->placeholder('Tell job seekers about your company, culture, and what makes it a great place to work...')
                    ->columnSpanFull(),
                TextInput::make('website')
                    ->url()
                    ->prefix('https://'),
                Select::make('industry')
                    ->options([
                        'Technology' => 'Technology',
                        'Healthcare' => 'Healthcare',
                        'Finance' => 'Finance',
                        'Education' => 'Education',
                        'Manufacturing' => 'Manufacturing',
                        'Retail' => 'Retail',
                        'Construction' => 'Construction',
                        'Hospitality' => 'Hospitality',
                        'Legal' => 'Legal',
                        'Marketing' => 'Marketing',
                        'Engineering' => 'Engineering',
                        'Other' => 'Other',
                    ]),
                Select::make('company_size')
                    ->label('Company Size')
                    ->options([
                        '1-10' => '1-10 employees',
                        '11-50' => '11-50 employees',
                        '51-200' => '51-200 employees',
                        '201-500' => '201-500 employees',
                        '501-1000' => '501-1000 employees',
                        '1000+' => '1000+ employees',
                    ]),
                TextInput::make('location')
                    ->placeholder('e.g. Kathmandu, Nepal'),
                TextInput::make('founded_year')
                    ->label('Founded Year')
                    ->numeric()
                    ->minValue(1800)
                    ->maxValue(date('Y')),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $company = auth()->user()->company;

        if (! $company) {
            Notification::make()->title('No company found')->danger()->send();
            return;
        }

        $data = $this->form->getState();
        unset($data['company_status']);

        $company->update($data);

        Notification::make()
            ->title('Company profile updated')
            ->success()
            ->send();
    }
}

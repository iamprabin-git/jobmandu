<?php

namespace App\Filament\Company\Pages;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CompanySettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static ?string $navigationLabel = 'Settings';
    protected static string|\UnitEnum|null $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.company.pages.company-settings';

    public ?array $logoData = [];
    public ?array $companyContactData = [];
    public ?array $personData = [];
    public ?array $passwordData = [];

    public function mount(): void
    {
        $user = auth()->user();
        $company = $user->company;

        $this->logoForm->fill([
            'logo_path' => $company?->logo_path,
        ]);

        $this->companyContactForm->fill([
            'company_name' => $company?->name,
            'company_email' => $company?->email ?? $user->email,
            'company_phone' => $company?->phone,
        ]);

        $this->personForm->fill([
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => $user->phone,
        ]);

        $this->passwordForm->fill();
    }

    public function logoForm(Schema $form): Schema
    {
        return $form
            ->schema([
                FileUpload::make('logo_path')
                    ->label('Company Logo')
                    ->image()
                    ->avatar()
                    ->directory('company-logos')
                    ->disk('public')
                    ->imageResizeMode('cover')
                    ->imageCropAspectRatio('1:1')
                    ->columnSpanFull(),
            ])
            ->statePath('logoData');
    }

    public function companyContactForm(Schema $form): Schema
    {
        return $form
            ->schema([
                TextInput::make('company_name')
                    ->label('Company Name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('company_email')
                    ->label('Company Email')
                    ->email()
                    ->required(),
                TextInput::make('company_phone')
                    ->label('Company Phone')
                    ->tel()
                    ->placeholder('+977-XXXXXXXXXX'),
            ])
            ->statePath('companyContactData');
    }

    public function personForm(Schema $form): Schema
    {
        return $form
            ->schema([
                TextInput::make('contact_name')
                    ->label('Full Name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('contact_email')
                    ->label('Email Address')
                    ->email()
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('contact_phone')
                    ->label('Mobile Number')
                    ->tel()
                    ->placeholder('+977-XXXXXXXXXX'),
            ])
            ->statePath('personData');
    }

    public function passwordForm(Schema $form): Schema
    {
        return $form
            ->schema([
                TextInput::make('password')
                    ->label('New Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(8),
                TextInput::make('password_confirmation')
                    ->label('Confirm New Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->same('password'),
            ])
            ->statePath('passwordData');
    }

    public function saveLogo(): void
    {
        $data = $this->logoForm->getState();
        $company = auth()->user()->company;

        if (! $company) {
            Notification::make()->title('No company found')->danger()->send();
            return;
        }

        $company->update(['logo_path' => $data['logo_path']]);

        Notification::make()->title('Logo updated successfully')->success()->send();
    }

    public function saveCompanyContact(): void
    {
        $data = $this->companyContactForm->getState();
        $company = auth()->user()->company;

        if (! $company) {
            Notification::make()->title('No company found')->danger()->send();
            return;
        }

        $company->update([
            'name' => $data['company_name'],
            'email' => $data['company_email'],
            'phone' => $data['company_phone'],
        ]);

        Notification::make()->title('Company contact updated')->success()->send();
    }

    public function savePerson(): void
    {
        $data = $this->personForm->getState();

        auth()->user()->update([
            'name' => $data['contact_name'],
            'phone' => $data['contact_phone'],
        ]);

        Notification::make()->title('Contact person details updated')->success()->send();
    }

    public function savePassword(): void
    {
        $data = $this->passwordForm->getState();

        auth()->user()->update(['password' => $data['password']]);

        $this->passwordForm->fill();

        Notification::make()->title('Password updated successfully')->success()->send();
    }

    protected function getForms(): array
    {
        return [
            'logoForm',
            'companyContactForm',
            'personForm',
            'passwordForm',
        ];
    }
}

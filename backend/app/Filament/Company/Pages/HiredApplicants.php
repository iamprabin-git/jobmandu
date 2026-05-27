<?php

namespace App\Filament\Company\Pages;

use App\Models\Application;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HiredApplicants extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;
    protected static ?string $navigationLabel = 'Hired';
    protected static string|\UnitEnum|null $navigationGroup = 'CRM';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.company.pages.table-page';

    public static function getNavigationBadge(): ?string
    {
        $companyId = auth()->user()?->company?->id;
        if (! $companyId) {
            return null;
        }

        $count = Application::query()
            ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
            ->whereIn('status', ['offered', 'hired'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'success';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->whereHas('jobPosting', fn (Builder $q) => $q->where('company_id', auth()->user()->company?->id))
                    ->whereIn('status', ['offered', 'hired'])
                    ->with(['jobPosting', 'user'])
                    ->latest('status_changed_at')
            )
            ->columns([
                TextColumn::make('applicant_name')->label('Applicant')->searchable()
                    ->description(fn (Application $r): ?string => $r->applicant_email),
                TextColumn::make('applicant_phone')->label('Phone')->placeholder('—'),
                TextColumn::make('jobPosting.title')->label('Job')->limit(25),
                TextColumn::make('status')->badge()
                    ->color(fn ($state): string => $state->value === 'hired' ? 'success' : 'warning'),
                TextColumn::make('status_changed_at')->label('Date')->dateTime()->sortable()->placeholder('—'),
            ]);
    }
}

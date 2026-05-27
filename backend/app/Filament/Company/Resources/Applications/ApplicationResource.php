<?php

namespace App\Filament\Company\Resources\Applications;

use App\Filament\Company\Resources\Applications\Pages\EditApplication;
use App\Filament\Company\Resources\Applications\Pages\ListApplications;
use App\Filament\Company\Resources\Applications\Schemas\ApplicationForm;
use App\Filament\Company\Resources\Applications\Tables\ApplicationsTable;
use App\Models\Application;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'All Applications';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $companyId = auth()->user()?->company?->id;
        if (! $companyId) {
            return null;
        }

        $count = \App\Models\Application::query()
            ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
            ->where('status', 'pending')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return ApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApplicationsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $companyId = auth()->user()->company?->id;

        return parent::getEloquentQuery()
            ->whereHas('jobPosting', fn (Builder $query) => $query->where('company_id', $companyId));
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplications::route('/'),
            'edit' => EditApplication::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

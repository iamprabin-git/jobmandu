<?php

namespace App\Filament\Widgets;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentEnquiries extends TableWidget
{
    protected static ?string $heading = 'Recent Enquiries';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Enquiry::query()
                    ->latest()
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('name')
                    ->icon('heroicon-m-user')
                    ->searchable(),

                TextColumn::make('email')
                    ->icon('heroicon-m-envelope')
                    ->size('sm')
                    ->color('gray'),

                TextColumn::make('subject')
                    ->limit(40)
                    ->placeholder('No subject'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (EnquiryStatus $state): string => match ($state) {
                        EnquiryStatus::New => 'danger',
                        EnquiryStatus::InProgress => 'warning',
                        EnquiryStatus::Resolved => 'success',
                    }),

                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->size('sm')
                    ->color('gray'),
            ])
            ->paginated(false)
            ->emptyStateHeading('No enquiries')
            ->emptyStateDescription('No contact form submissions yet.')
            ->emptyStateIcon('heroicon-o-envelope');
    }
}

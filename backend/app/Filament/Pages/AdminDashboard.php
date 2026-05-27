<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ApplicationsChart;
use App\Filament\Widgets\JobsByStatusChart;
use App\Filament\Widgets\LatestApplications;
use App\Filament\Widgets\PendingApprovals;
use App\Filament\Widgets\PendingJobs;
use App\Filament\Widgets\RecentEnquiries;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\UserGrowthChart;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class AdminDashboard extends BaseDashboard
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -2;

    public function getWidgets(): array
    {
        return [
            StatsOverview::class,
            ApplicationsChart::class,
            UserGrowthChart::class,
            JobsByStatusChart::class,
            PendingApprovals::class,
            PendingJobs::class,
            LatestApplications::class,
            RecentEnquiries::class,
        ];
    }

    public function getColumns(): int|array
    {
        return [
            'sm' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }
}

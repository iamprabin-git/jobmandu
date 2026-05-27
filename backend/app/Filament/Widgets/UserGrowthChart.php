<?php

namespace App\Filament\Widgets;

use App\Models\Company;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class UserGrowthChart extends ChartWidget
{
    protected ?string $heading = 'User & Company Growth';

    protected static ?int $sort = -1;

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = [
        'sm' => 1,
        'md' => 1,
        'xl' => 2,
    ];

    protected function getData(): array
    {
        $months = 6;
        $labels = [];
        $userData = [];
        $companyData = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = Carbon::now()->subMonths($i)->startOfMonth();
            $end = Carbon::now()->subMonths($i)->endOfMonth();

            $labels[] = $start->format('M Y');
            $userData[] = User::where('role', 'user')
                ->whereBetween('created_at', [$start, $end])
                ->count();
            $companyData[] = Company::whereBetween('created_at', [$start, $end])
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Job Seekers',
                    'data' => $userData,
                    'backgroundColor' => 'rgba(99, 102, 241, 0.8)',
                    'borderRadius' => 6,
                    'barPercentage' => 0.7,
                ],
                [
                    'label' => 'Companies',
                    'data' => $companyData,
                    'backgroundColor' => 'rgba(16, 185, 129, 0.8)',
                    'borderRadius' => 6,
                    'barPercentage' => 0.7,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['padding' => 16, 'usePointStyle' => true],
                ],
            ],
        ];
    }
}

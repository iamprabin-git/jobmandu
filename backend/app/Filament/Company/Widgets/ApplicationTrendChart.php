<?php

namespace App\Filament\Company\Widgets;

use App\Models\Application;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class ApplicationTrendChart extends ChartWidget
{
    protected ?string $heading = 'Applications Over Time';
    protected ?string $description = 'Daily applications received in the last 30 days';
    protected int|string|array $columnSpan = 'full';

    public static function getSort(): int
    {
        return 3;
    }

    protected function getData(): array
    {
        $companyId = auth()->user()->company?->id;

        if (! $companyId) {
            return ['datasets' => [], 'labels' => []];
        }

        $days = 30;
        $labels = [];
        $applications = [];
        $hired = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('M d');

            $applications[] = Application::query()
                ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
                ->whereDate('created_at', $date)
                ->count();

            $hired[] = Application::query()
                ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
                ->where('status', 'hired')
                ->whereDate('status_changed_at', $date)
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Applications',
                    'data' => $applications,
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 2,
                    'pointHoverRadius' => 5,
                ],
                [
                    'label' => 'Hired',
                    'data' => $hired,
                    'borderColor' => '#22c55e',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 2,
                    'pointHoverRadius' => 5,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'top',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'padding' => 16,
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['stepSize' => 1],
                    'grid' => ['display' => true, 'drawBorder' => false],
                ],
                'x' => [
                    'grid' => ['display' => false],
                    'ticks' => ['maxTicksLimit' => 10],
                ],
            ],
        ];
    }
}

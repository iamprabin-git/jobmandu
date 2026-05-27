<?php

namespace App\Filament\Widgets;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Filament\Widgets\ChartWidget;

class JobsByStatusChart extends ChartWidget
{
    protected ?string $heading = 'Jobs by Status';

    protected static ?int $sort = -1;

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = [
        'sm' => 1,
        'md' => 1,
        'xl' => 1,
    ];

    protected function getData(): array
    {
        $statuses = JobPostingStatus::cases();
        $labels = [];
        $data = [];
        $colors = [];

        $colorMap = [
            'draft' => 'rgb(156, 163, 175)',
            'pending' => 'rgb(251, 191, 36)',
            'published' => 'rgb(34, 197, 94)',
            'rejected' => 'rgb(239, 68, 68)',
            'closed' => 'rgb(107, 114, 128)',
        ];

        foreach ($statuses as $status) {
            $count = JobPosting::where('status', $status)->count();
            if ($count > 0) {
                $labels[] = ucfirst($status->value);
                $data[] = $count;
                $colors[] = $colorMap[$status->value] ?? 'rgb(99, 102, 241)';
            }
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['padding' => 16, 'usePointStyle' => true],
                ],
            ],
            'cutout' => '65%',
        ];
    }
}

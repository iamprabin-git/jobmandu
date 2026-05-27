<?php

namespace App\Filament\Company\Widgets;

use App\Models\Application;
use Filament\Widgets\ChartWidget;

class ApplicationPipelineChart extends ChartWidget
{
    protected ?string $heading = 'Application Pipeline';
    protected ?string $description = 'Distribution of applicants across hiring stages';
    protected int|string|array $columnSpan = 1;

    public static function getSort(): int
    {
        return 2;
    }

    protected function getData(): array
    {
        $companyId = auth()->user()->company?->id;

        if (! $companyId) {
            return ['datasets' => [], 'labels' => []];
        }

        $statuses = [
            'pending' => ['label' => 'Pending', 'color' => '#9ca3af'],
            'reviewed' => ['label' => 'Reviewed', 'color' => '#60a5fa'],
            'shortlisted' => ['label' => 'Shortlisted', 'color' => '#818cf8'],
            'interview' => ['label' => 'Interview', 'color' => '#fbbf24'],
            'offered' => ['label' => 'Offered', 'color' => '#34d399'],
            'hired' => ['label' => 'Hired', 'color' => '#22c55e'],
            'rejected' => ['label' => 'Rejected', 'color' => '#f87171'],
        ];

        $data = [];
        $labels = [];
        $colors = [];

        foreach ($statuses as $status => $config) {
            $count = Application::query()
                ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
                ->where('status', $status)
                ->count();

            if ($count > 0) {
                $data[] = $count;
                $labels[] = $config['label']." ($count)";
                $colors[] = $config['color'];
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
                    'position' => 'right',
                    'labels' => [
                        'padding' => 12,
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                    ],
                ],
            ],
            'cutout' => '65%',
        ];
    }
}

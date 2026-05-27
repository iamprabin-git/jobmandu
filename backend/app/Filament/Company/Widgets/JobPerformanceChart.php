<?php

namespace App\Filament\Company\Widgets;

use App\Models\JobPosting;
use Filament\Widgets\ChartWidget;

class JobPerformanceChart extends ChartWidget
{
    protected ?string $heading = 'Applications per Job';
    protected ?string $description = 'Which job postings attract the most candidates';
    protected int|string|array $columnSpan = 1;

    public static function getSort(): int
    {
        return 4;
    }

    protected function getData(): array
    {
        $companyId = auth()->user()->company?->id;

        if (! $companyId) {
            return ['datasets' => [], 'labels' => []];
        }

        $jobs = JobPosting::query()
            ->where('company_id', $companyId)
            ->withCount('applications')
            ->orderByDesc('applications_count')
            ->limit(8)
            ->get();

        $labels = $jobs->map(fn ($j) => strlen($j->title) > 20 ? substr($j->title, 0, 20).'...' : $j->title)->toArray();
        $data = $jobs->pluck('applications_count')->toArray();

        $colors = [
            '#6366f1', '#8b5cf6', '#a78bfa', '#c4b5fd',
            '#818cf8', '#6d28d9', '#7c3aed', '#5b21b6',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Applications',
                    'data' => $data,
                    'backgroundColor' => array_slice($colors, 0, count($data)),
                    'borderRadius' => 6,
                    'borderSkipped' => false,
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
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => ['stepSize' => 1],
                    'grid' => ['display' => true, 'drawBorder' => false],
                ],
                'y' => [
                    'grid' => ['display' => false],
                ],
            ],
        ];
    }
}

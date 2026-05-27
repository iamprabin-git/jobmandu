<?php

namespace App\Filament\Company\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\JobPostingStatus;
use App\Models\Application;
use App\Models\JobPosting;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CompanyStatsWidget extends StatsOverviewWidget
{
    public static function getSort(): int
    {
        return 1;
    }

    protected function getStats(): array
    {
        $companyId = auth()->user()->company?->id;

        if (! $companyId) {
            return [];
        }

        $appQuery = fn () => Application::query()->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId));

        $activeJobs = JobPosting::query()->where('company_id', $companyId)->where('status', JobPostingStatus::Published)->count();
        $totalJobs = JobPosting::query()->where('company_id', $companyId)->count();
        $totalApplications = $appQuery()->count();
        $pending = $appQuery()->where('status', 'pending')->count();
        $shortlisted = $appQuery()->where('status', 'shortlisted')->count();
        $interviews = $appQuery()->where('status', 'interview')->count();
        $hired = $appQuery()->where('status', 'hired')->count();
        $rejected = $appQuery()->where('status', 'rejected')->count();

        $last7 = $this->getWeeklyTrend($companyId);
        $hireRate = $totalApplications > 0 ? round(($hired / $totalApplications) * 100, 1) : 0;

        return [
            Stat::make('Active Jobs', $activeJobs)
                ->description($totalJobs.' total listings')
                ->descriptionIcon('heroicon-o-briefcase')
                ->color('success')
                ->chart($this->getJobTrend($companyId)),

            Stat::make('Total Applications', $totalApplications)
                ->description($pending > 0 ? $pending.' need review' : 'All reviewed')
                ->descriptionIcon('heroicon-o-document-text')
                ->color($pending > 0 ? 'warning' : 'success')
                ->chart($last7),

            Stat::make('Shortlisted', $shortlisted)
                ->description($interviews.' in interviews')
                ->descriptionIcon('heroicon-o-star')
                ->color('primary'),

            Stat::make('Hired', $hired)
                ->description($hireRate.'% hire rate')
                ->descriptionIcon('heroicon-o-check-badge')
                ->color('success'),

            Stat::make('Rejected', $rejected)
                ->description('candidates')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger'),

            Stat::make('Interviews', $interviews)
                ->description('scheduled')
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color('warning'),
        ];
    }

    private function getWeeklyTrend(int $companyId): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $data[] = Application::query()
                ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
                ->whereDate('created_at', $date)
                ->count();
        }

        return $data;
    }

    private function getJobTrend(int $companyId): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $data[] = JobPosting::query()
                ->where('company_id', $companyId)
                ->where('status', JobPostingStatus::Published)
                ->whereDate('created_at', '<=', $date)
                ->count();
        }

        return $data;
    }
}

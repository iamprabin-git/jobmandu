<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyStatus;
use App\Enums\EnquiryStatus;
use App\Enums\JobPostingStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Enquiry;
use App\Models\JobPosting;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -3;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $totalUsers = User::where('role', 'user')->count();
        $newUsersThisMonth = User::where('role', 'user')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $totalCompanies = Company::count();
        $pendingCompanies = Company::where('status', CompanyStatus::Pending)->count();

        $totalJobs = JobPosting::count();
        $activeJobs = JobPosting::where('status', JobPostingStatus::Published)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();
        $pendingJobs = JobPosting::where('status', JobPostingStatus::Pending)->count();

        $totalApplications = Application::count();
        $hiredCount = Application::where('status', ApplicationStatus::Hired)->count();

        $newEnquiries = Enquiry::where('status', EnquiryStatus::New)->count();

        return [
            Stat::make('Job Seekers', number_format($totalUsers))
                ->description("+{$newUsersThisMonth} this month")
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('primary')
                ->chart($this->getUserTrend()),

            Stat::make('Companies', number_format($totalCompanies))
                ->description($pendingCompanies > 0 ? "{$pendingCompanies} pending approval" : 'All reviewed')
                ->descriptionIcon($pendingCompanies > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-circle')
                ->color($pendingCompanies > 0 ? 'warning' : 'success'),

            Stat::make('Job Postings', number_format($totalJobs))
                ->description("{$activeJobs} active, {$pendingJobs} pending")
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('info')
                ->chart($this->getJobTrend()),

            Stat::make('Applications', number_format($totalApplications))
                ->description("{$hiredCount} hired")
                ->descriptionIcon('heroicon-m-document-check')
                ->color('success')
                ->chart($this->getApplicationTrend()),

            Stat::make('Hire Rate', $totalApplications > 0 ? round(($hiredCount / $totalApplications) * 100, 1) . '%' : '0%')
                ->description('Applications to hire')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),

            Stat::make('Open Enquiries', number_format($newEnquiries))
                ->description($newEnquiries > 0 ? 'Needs attention' : 'All clear')
                ->descriptionIcon($newEnquiries > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($newEnquiries > 0 ? 'danger' : 'success'),
        ];
    }

    protected function getColumns(): int
    {
        return 3;
    }

    private function getUserTrend(): array
    {
        return $this->getTrendData(User::query()->where('role', 'user'));
    }

    private function getJobTrend(): array
    {
        return $this->getTrendData(JobPosting::query());
    }

    private function getApplicationTrend(): array
    {
        return $this->getTrendData(Application::query());
    }

    private function getTrendData($query, int $days = 7): array
    {
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $data[] = (clone $query)
                ->whereDate('created_at', $date)
                ->count();
        }

        return $data;
    }
}

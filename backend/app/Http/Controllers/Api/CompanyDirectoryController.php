<?php

namespace App\Http\Controllers\Api;

use App\Enums\CompanyStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Company::query()
            ->where('status', CompanyStatus::Approved)
            ->withCount(['jobPostings' => fn ($q) => $q->where('status', 'published')])
            ->latest();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($industry = $request->string('industry')->trim()->toString()) {
            $query->where('industry', 'like', "%{$industry}%");
        }

        $companies = $query->paginate(12);

        $companies->through(fn (Company $company) => [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'description' => $company->description,
            'industry' => $company->industry,
            'company_size' => $company->company_size,
            'location' => $company->location,
            'website' => $company->website,
            'logo_url' => $company->logo_path ? asset('storage/'.$company->logo_path) : null,
            'open_positions' => $company->job_postings_count,
        ]);

        return response()->json($companies);
    }

    public function show(string $slug): JsonResponse
    {
        $company = Company::query()
            ->where('status', CompanyStatus::Approved)
            ->where('slug', $slug)
            ->withCount(['jobPostings' => fn ($q) => $q->where('status', 'published')])
            ->firstOrFail();

        $jobs = $company->jobPostings()
            ->published()
            ->latest('published_at')
            ->get()
            ->map(fn ($job) => [
                'id' => $job->id,
                'title' => $job->title,
                'slug' => $job->slug,
                'location' => $job->location,
                'employment_type' => $job->employment_type,
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
                'published_at' => $job->published_at,
            ]);

        return response()->json([
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'description' => $company->description,
                'industry' => $company->industry,
                'company_size' => $company->company_size,
                'location' => $company->location,
                'website' => $company->website,
                'phone' => $company->phone,
                'email' => $company->email,
                'founded_year' => $company->founded_year,
                'logo_url' => $company->logo_path ? asset('storage/'.$company->logo_path) : null,
                'open_positions' => $company->job_postings_count,
                'jobs' => $jobs,
            ],
        ]);
    }
}

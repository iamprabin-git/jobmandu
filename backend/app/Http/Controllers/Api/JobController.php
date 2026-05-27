<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JobPosting::query()
            ->published()
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with('company:id,name,slug,logo_path')
            ->latest('published_at');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($location = $request->string('location')->trim()->toString()) {
            $query->where('location', 'like', "%{$location}%");
        }

        $jobs = $query->paginate(12);

        return response()->json($jobs);
    }

    public function show(string $slug): JsonResponse
    {
        $job = JobPosting::query()
            ->published()
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with('company:id,name,slug,website,logo_path,description')
            ->where('slug', $slug)
            ->firstOrFail();

        $related = JobPosting::query()
            ->published()
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with('company:id,name,slug,logo_path')
            ->where('id', '!=', $job->id)
            ->where(function ($q) use ($job) {
                $q->where('company_id', $job->company_id)
                    ->orWhere('employment_type', $job->employment_type)
                    ->orWhere('location', 'like', '%' . ($job->location ?? '') . '%');
            })
            ->latest('published_at')
            ->limit(6)
            ->get()
            ->map(fn (JobPosting $j) => $this->transformJob($j));

        return response()->json([
            'data' => $this->transformJob($job, detailed: true),
            'related' => $related,
        ]);
    }

    private function transformJob(JobPosting $job, bool $detailed = false): array
    {
        $payload = [
            'id' => $job->id,
            'title' => $job->title,
            'slug' => $job->slug,
            'location' => $job->location,
            'employment_type' => $job->employment_type,
            'salary_min' => $job->salary_min,
            'salary_max' => $job->salary_max,
            'published_at' => $job->published_at,
            'expires_at' => $job->expires_at,
            'company' => $job->company,
        ];

        if ($detailed) {
            $payload['description'] = $job->description;
            $payload['job_level'] = $job->job_level;
            $payload['education'] = $job->education;
            $payload['experience'] = $job->experience;
            $payload['desired_candidate'] = $job->desired_candidate;
            $payload['work_shift'] = $job->work_shift;
            $payload['no_of_openings'] = $job->no_of_openings;
            $payload['category'] = $job->category;
            $payload['required_skills'] = $job->required_skills ?? [];
        }

        return $payload;
    }
}

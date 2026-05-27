<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $jobs = $request->user()
            ->savedJobs()
            ->with('company:id,name,slug,logo_path')
            ->published()
            ->latest('saved_jobs.created_at')
            ->get()
            ->map(fn (JobPosting $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'slug' => $job->slug,
                'location' => $job->location,
                'employment_type' => $job->employment_type,
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
                'published_at' => $job->published_at,
                'company' => $job->company,
                'saved_at' => $job->pivot->created_at,
            ]);

        return response()->json(['data' => $jobs]);
    }

    public function toggle(Request $request, string $slug): JsonResponse
    {
        $job = JobPosting::query()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $exists = $user->savedJobs()->where('job_posting_id', $job->id)->exists();

        if ($exists) {
            $user->savedJobs()->detach($job->id);

            return response()->json(['saved' => false, 'message' => 'Job removed from saved list.']);
        }

        $user->savedJobs()->attach($job->id);

        return response()->json(['saved' => true, 'message' => 'Job saved.']);
    }

    public function check(Request $request): JsonResponse
    {
        $ids = $request->user()->savedJobs()->pluck('job_posting_id');

        return response()->json(['data' => $ids]);
    }
}

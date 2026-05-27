<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\Admin\NewApplicationSubmitted;
use App\Notifications\NewApplicationReceived;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function store(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== UserRole::User) {
            return response()->json([
                'message' => 'Only job seeker accounts can apply for jobs.',
            ], 403);
        }

        if (! $user->isVerified()) {
            return response()->json([
                'message' => 'You must verify your email before applying for jobs.',
            ], 403);
        }

        if (! $user->hasCompleteProfile()) {
            $missing = $user->profileMissingFields();

            return response()->json([
                'message' => 'Your profile is incomplete. Please add your '.implode(', ', $missing).' before applying.',
                'missing_fields' => $missing,
            ], 422);
        }

        $job = JobPosting::query()->published()->where('slug', $slug)->firstOrFail();

        if (Application::query()->where('job_posting_id', $job->id)->where('user_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'You have already applied for this job.',
            ], 422);
        }

        $rules = [
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ];

        if (empty($user->resume_path)) {
            $rules['resume'] = ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'];
        }

        $validated = $request->validate($rules);

        $resumePath = isset($validated['resume'])
            ? $validated['resume']->store('resumes/'.$user->id, 'public')
            : $user->resume_path;

        $application = Application::query()->create([
            'job_posting_id' => $job->id,
            'user_id' => $user->id,
            'applicant_name' => $user->name,
            'applicant_email' => $user->email,
            'applicant_phone' => $user->phone,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'status' => ApplicationStatus::Pending,
        ]);

        $application->loadMissing(['jobPosting.company.user']);
        $companyUser = $application->jobPosting?->company?->user;
        if ($companyUser) {
            try {
                $companyUser->notify(new NewApplicationReceived($application));
            } catch (\Throwable $e) {
                \Log::error('Failed to send new application notification: '.$e->getMessage());
            }
        }

        try {
            $admins = User::query()->where('role', UserRole::Admin)->get();
            foreach ($admins as $admin) {
                $admin->notify(new NewApplicationSubmitted($application));
            }
        } catch (\Throwable $e) {
            \Log::error('Admin application notification failed: '.$e->getMessage());
        }

        return response()->json([
            'message' => 'Application submitted successfully.',
            'application' => [
                'id' => $application->id,
                'status' => $application->status->value,
                'job' => [
                    'title' => $job->title,
                    'slug' => $job->slug,
                ],
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = $request->query('filter', 'applied');

        $query = Application::query()
            ->where('user_id', $user->id)
            ->with(['jobPosting.company:id,name,slug,logo_path', 'conversation:id,application_id']);

        match ($filter) {
            'interviews' => $query->where('status', ApplicationStatus::Interview)
                ->where('archived_by_seeker', false),
            'archived' => $query->where('archived_by_seeker', true),
            default => $query->where('archived_by_seeker', false),
        };

        $applications = $query
            ->latest()
            ->get()
            ->map(fn (Application $a) => [
                'id' => $a->id,
                'status' => $a->status->value,
                'created_at' => $a->created_at,
                'status_changed_at' => $a->status_changed_at,
                'interview_date' => $a->interview_date,
                'interview_location' => $a->interview_location,
                'rejection_reason' => $a->rejection_reason,
                'archived' => $a->archived_by_seeker,
                'has_conversation' => $a->conversation !== null,
                'conversation_id' => $a->conversation?->id,
                'job' => [
                    'title' => $a->jobPosting->title,
                    'slug' => $a->jobPosting->slug,
                    'company' => $a->jobPosting->company->name,
                    'company_slug' => $a->jobPosting->company->slug,
                    'company_logo' => $a->jobPosting->company->logo_path
                        ? asset('storage/'.$a->jobPosting->company->logo_path)
                        : null,
                    'location' => $a->jobPosting->location,
                ],
            ]);

        $counts = [
            'applied' => Application::query()->where('user_id', $user->id)->where('archived_by_seeker', false)->count(),
            'interviews' => Application::query()->where('user_id', $user->id)->where('status', ApplicationStatus::Interview)->where('archived_by_seeker', false)->count(),
            'archived' => Application::query()->where('user_id', $user->id)->where('archived_by_seeker', true)->count(),
        ];

        $savedCount = $user->savedJobs()->count();

        return response()->json([
            'data' => $applications,
            'counts' => array_merge($counts, ['saved' => $savedCount]),
        ]);
    }

    public function archive(Request $request, int $id): JsonResponse
    {
        $application = Application::query()
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $application->update(['archived_by_seeker' => true]);

        return response()->json(['message' => 'Application archived.']);
    }

    public function unarchive(Request $request, int $id): JsonResponse
    {
        $application = Application::query()
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $application->update(['archived_by_seeker' => false]);

        return response()->json(['message' => 'Application restored.']);
    }

    public function withdraw(Request $request, int $id): JsonResponse
    {
        $application = Application::query()
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->whereNotIn('status', [ApplicationStatus::Withdrawn, ApplicationStatus::Hired, ApplicationStatus::Rejected])
            ->firstOrFail();

        $application->update([
            'status' => ApplicationStatus::Withdrawn,
            'status_changed_at' => now(),
        ]);

        return response()->json(['message' => 'Application withdrawn.']);
    }
}

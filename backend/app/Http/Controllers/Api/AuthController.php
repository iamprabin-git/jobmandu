<?php

namespace App\Http\Controllers\Api;

use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\AdminNewRegistrationMail;
use App\Mail\WelcomeCompanyMail;
use App\Mail\WelcomeJobSeekerMail;
use App\Models\Company;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\Admin\NewUserRegistered;
use App\Services\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private EmailVerificationService $verificationService) {}

    public function registerUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $plainPassword = $validated['password'];

        $user = User::query()->create([
            ...$validated,
            'role' => UserRole::User,
        ]);

        $emailSent = $this->verificationService->sendVerificationEmail($user);

        $this->sendRegistrationEmails($user, 'job_seeker', $plainPassword);

        $user->refresh();

        if ($user->isVerified()) {
            return response()->json([
                'message' => 'Registration successful. Your account has been auto-verified (development mode).',
                'auto_verified' => true,
                'user' => $this->userPayload($user),
            ], 201);
        }

        return response()->json([
            'message' => $emailSent
                ? 'Registration successful. Please check your email to verify your account.'
                : 'Registration successful but we could not send a verification email. Please try resending it.',
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function registerCompany(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'company_name' => ['required', 'string', 'max:255'],
            'company_description' => ['nullable', 'string'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);

        $plainPassword = $validated['password'];

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => UserRole::Company,
            'email_verified_at' => now(),
        ]);

        $company = Company::query()->create([
            'user_id' => $user->id,
            'name' => $validated['company_name'],
            'description' => $validated['company_description'] ?? null,
            'website' => $validated['website'] ?? null,
            'status' => CompanyStatus::Pending,
        ]);

        $this->sendRegistrationEmails($user, 'company', $plainPassword, $company);

        return response()->json([
            'message' => 'Company registration submitted. An admin will review your account shortly.',
            'user' => $this->userPayload($user->load('company')),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->isJobSeeker() && ! $user->isVerified()) {
            throw ValidationException::withMessages([
                'email' => ['Please verify your email before logging in.'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user->load('company')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()->load('company')),
        ]);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $user = $this->verificationService->verify($validated['token']);

        if (! $user) {
            return response()->json([
                'message' => 'Invalid or expired verification token.',
            ], 422);
        }

        return response()->json([
            'message' => 'Email verified successfully. You can now log in and apply for jobs.',
            'user' => $this->userPayload($user),
        ]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->where('role', UserRole::User)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'If an account exists, a verification email has been sent.',
            ]);
        }

        if ($user->isVerified()) {
            return response()->json([
                'message' => 'This email is already verified.',
            ]);
        }

        $emailSent = $this->verificationService->sendVerificationEmail($user);

        $user->refresh();

        if ($user->isVerified()) {
            return response()->json([
                'message' => 'Your account has been auto-verified (development mode). You can now log in.',
                'auto_verified' => true,
            ]);
        }

        return response()->json([
            'message' => $emailSent
                ? 'Verification email sent. Please check your inbox.'
                : 'Could not send verification email. Please check your mail configuration.',
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::query()->where('email', $request->email)->first();

        if ($user) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()],
            );

            $resetUrl = config('app.frontend_url', 'http://localhost:3000')
                .'/reset-password?token='.$token.'&email='.urlencode($user->email);

            try {
                Mail::send('mail.password-reset', ['user' => $user, 'resetUrl' => $resetUrl], function ($message) use ($user) {
                    $message->to($user->email)->subject('Reset Your Password - JobMandu');
                });
            } catch (\Throwable $e) {
                \Log::error('Password reset email failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'message' => 'If an account exists with that email, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid or expired reset token.'],
            ]);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();

            throw ValidationException::withMessages([
                'email' => ['This reset link has expired. Please request a new one.'],
            ]);
        }

        $user = User::query()->where('email', $request->email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['No account found with this email address.'],
            ]);
        }

        $user->update(['password' => $request->password]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json([
            'message' => 'Your password has been reset successfully.',
        ]);
    }

    private function sendRegistrationEmails(User $user, string $type, string $plainPassword, ?Company $company = null): void
    {
        try {
            $adminEmail = SiteSetting::current()->email ?? config('mail.from.address');

            if ($type === 'company' && $company) {
                Mail::to($user->email)->send(new WelcomeCompanyMail($user, $company, $plainPassword));
                Mail::to($adminEmail)->send(new AdminNewRegistrationMail($user, 'company', $company->name));
            } else {
                Mail::to($user->email)->send(new WelcomeJobSeekerMail($user, $plainPassword));
                Mail::to($adminEmail)->send(new AdminNewRegistrationMail($user, 'job seeker'));
            }
        } catch (\Throwable $e) {
            \Log::error('Registration email failed: '.$e->getMessage(), ['user' => $user->email, 'type' => $type]);
            report($e);
        }

        try {
            $admins = User::query()->where('role', UserRole::Admin)->get();
            foreach ($admins as $admin) {
                $admin->notify(new NewUserRegistered($user, $type === 'company' ? 'company' : 'job_seeker'));
            }
        } catch (\Throwable $e) {
            \Log::error('Admin notification failed: '.$e->getMessage());
        }
    }

    private function userPayload(User $user): array
    {
        $payload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'email_verified' => $user->isVerified(),
            'company' => $user->company ? [
                'id' => $user->company->id,
                'name' => $user->company->name,
                'status' => $user->company->status->value,
            ] : null,
        ];

        if ($user->isJobSeeker()) {
            $payload['profile_complete'] = $user->hasCompleteProfile();
            $payload['has_resume'] = ! empty($user->resume_path);
            $payload['has_skills'] = ! empty($user->skills) && count($user->skills) > 0;
            $payload['has_phone'] = ! empty($user->phone);
            $payload['phone'] = $user->phone;
            $payload['headline'] = $user->headline;
            $payload['skills'] = $user->skills ?? [];
            $payload['resume_url'] = $user->resume_path ? asset('storage/'.$user->resume_path) : null;
        }

        return $payload;
    }
}

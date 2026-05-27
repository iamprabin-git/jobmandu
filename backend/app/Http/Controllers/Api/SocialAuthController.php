<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\AdminNewRegistrationMail;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse|JsonResponse
    {
        if (! in_array($provider, ['google', 'facebook'])) {
            return response()->json(['message' => 'Unsupported provider.'], 422);
        }

        return Socialite::driver($provider)->stateless()->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        if (! in_array($provider, ['google', 'facebook'])) {
            return redirect($this->frontendUrl('/jobseeker?tab=login&error=unsupported_provider'));
        }

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (\Throwable) {
            return redirect($this->frontendUrl('/jobseeker?tab=login&error=social_auth_failed'));
        }

        if (empty($socialUser->getEmail())) {
            return redirect($this->frontendUrl('/jobseeker?tab=login&error=no_email'));
        }

        $user = User::query()
            ->where('social_provider', $provider)
            ->where('social_id', $socialUser->getId())
            ->first();

        if (! $user) {
            $user = User::query()->where('email', $socialUser->getEmail())->first();

            if ($user) {
                $user->update([
                    'social_provider' => $provider,
                    'social_id' => $socialUser->getId(),
                    'avatar_url' => $socialUser->getAvatar(),
                ]);

                if (! $user->isVerified()) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            }
        }

        $isNew = false;

        if (! $user) {
            $isNew = true;
            $user = User::query()->create([
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $socialUser->getEmail(),
                'password' => bcrypt(Str::random(32)),
                'role' => UserRole::User,
                'social_provider' => $provider,
                'social_id' => $socialUser->getId(),
                'avatar_url' => $socialUser->getAvatar(),
                'email_verified_at' => now(),
            ]);

            try {
                $adminEmail = SiteSetting::current()->email ?? config('mail.from.address');
                Mail::to($adminEmail)->send(new AdminNewRegistrationMail($user, 'job seeker'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $token = $user->createToken('api-token')->plainTextToken;

        $params = http_build_query([
            'token' => $token,
            'new' => $isNew ? '1' : '0',
        ]);

        return redirect($this->frontendUrl("/auth/social-callback?{$params}"));
    }

    private function frontendUrl(string $path): string
    {
        return rtrim(config('app.frontend_url'), '/').$path;
    }
}

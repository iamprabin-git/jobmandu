<?php

namespace App\Services;

use App\Mail\UserVerificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailVerificationService
{
    public function sendVerificationEmail(User $user): bool
    {
        $user->forceFill([
            'verification_token' => Str::random(64),
            'verification_token_expires_at' => now()->addHours(24),
        ])->save();

        try {
            Mail::to($user->email)->send(new UserVerificationMail($user));

            return true;
        } catch (\Throwable $e) {
            report($e);

            if (app()->environment('local')) {
                $user->forceFill([
                    'email_verified_at' => now(),
                    'verification_token' => null,
                    'verification_token_expires_at' => null,
                ])->save();
            }

            return false;
        }
    }

    public function verify(string $token): ?User
    {
        $user = User::query()
            ->where('verification_token', $token)
            ->where('verification_token_expires_at', '>', now())
            ->first();

        if (! $user) {
            return null;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'verification_token' => null,
            'verification_token_expires_at' => null,
        ])->save();

        return $user;
    }
}

<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'social_provider', 'social_id', 'avatar_url', 'verification_token', 'verification_token_expires_at', 'phone', 'headline', 'bio', 'location', 'resume_path', 'skills'])]
#[Hidden(['password', 'remember_token', 'verification_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verification_token_expires_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'skills' => 'array',
        ];
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(JobPosting::class, 'saved_jobs')
            ->withTimestamps();
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isJobSeeker(): bool
    {
        return $this->role === UserRole::User;
    }

    public function hasCompleteProfile(): bool
    {
        return ! empty($this->phone)
            && ! empty($this->resume_path)
            && ! empty($this->skills) && count($this->skills) > 0;
    }

    public function profileMissingFields(): array
    {
        $missing = [];
        if (empty($this->phone)) {
            $missing[] = 'phone number';
        }
        if (empty($this->resume_path)) {
            $missing[] = 'resume';
        }
        if (empty($this->skills) || count($this->skills) === 0) {
            $missing[] = 'skills';
        }

        return $missing;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCompanyUser(): bool
    {
        return $this->role === UserRole::Company;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'company' => $this->isCompanyUser() && $this->company?->isApproved() === true,
            default => false,
        };
    }
}

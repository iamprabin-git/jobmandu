<?php

namespace App\Models;

use App\Enums\JobPostingStatus;
use Database\Factories\JobPostingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'company_id',
    'title',
    'slug',
    'description',
    'location',
    'employment_type',
    'job_level',
    'education',
    'experience',
    'desired_candidate',
    'work_shift',
    'no_of_openings',
    'category',
    'required_skills',
    'salary_min',
    'salary_max',
    'status',
    'published_at',
    'expires_at',
    'rejection_reason',
    'approved_at',
    'approved_by',
])]
class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => JobPostingStatus::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'required_skills' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobPosting $jobPosting): void {
            if (empty($jobPosting->slug)) {
                $jobPosting->slug = Str::slug($jobPosting->title).'-'.Str::random(6);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPendingApproval(): bool
    {
        return $this->status === JobPostingStatus::Pending;
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', JobPostingStatus::Published)
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function isPublished(): bool
    {
        return $this->status === JobPostingStatus::Published
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}

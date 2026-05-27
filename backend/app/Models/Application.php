<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'job_posting_id',
    'user_id',
    'applicant_name',
    'applicant_email',
    'applicant_phone',
    'cover_letter',
    'resume_path',
    'status',
    'company_notes',
    'interview_date',
    'interview_location',
    'rejection_reason',
    'status_changed_at',
    'status_changed_by',
    'archived_by_seeker',
])]
class Application extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'interview_date' => 'datetime',
            'status_changed_at' => 'datetime',
            'archived_by_seeker' => 'boolean',
        ];
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status->value);
    }
}

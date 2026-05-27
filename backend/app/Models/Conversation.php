<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'application_id',
    'job_seeker_id',
    'company_id',
    'subject',
    'archived_by_seeker',
    'archived_by_company',
    'spam_by_seeker',
    'spam_by_company',
    'last_message_at',
])]
class Conversation extends Model
{
    protected function casts(): array
    {
        return [
            'archived_by_seeker' => 'boolean',
            'archived_by_company' => 'boolean',
            'spam_by_seeker' => 'boolean',
            'spam_by_company' => 'boolean',
            'last_message_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function jobSeeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'job_seeker_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function unreadCountFor(string $type): int
    {
        return $this->messages()
            ->whereNull('read_at')
            ->where('sender_type', '!=', $type)
            ->count();
    }
}

<?php

namespace App\Filament\Company\Resources\JobPostings\Pages;

use App\Enums\JobPostingStatus;
use App\Filament\Company\Resources\JobPostings\JobPostingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateJobPosting extends CreateRecord
{
    protected static string $resource = JobPostingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_id'] = auth()->user()->company->id;

        if (($data['status'] ?? null) === JobPostingStatus::Published->value) {
            $data['status'] = JobPostingStatus::Pending->value;
            $data['published_at'] = null;
        }

        return $data;
    }
}

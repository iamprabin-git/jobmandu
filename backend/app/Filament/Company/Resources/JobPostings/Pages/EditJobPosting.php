<?php

namespace App\Filament\Company\Resources\JobPostings\Pages;

use App\Enums\JobPostingStatus;
use App\Filament\Company\Resources\JobPostings\JobPostingResource;
use Filament\Resources\Pages\EditRecord;

class EditJobPosting extends EditRecord
{
    protected static string $resource = JobPostingResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === JobPostingStatus::Published->value) {
            $data['status'] = JobPostingStatus::Pending->value;
            $data['published_at'] = null;
        }

        return $data;
    }
}

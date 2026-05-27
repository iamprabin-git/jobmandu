<?php

namespace App\Filament\Company\Resources\Applications\Pages;

use App\Enums\ApplicationStatus;
use App\Filament\Company\Resources\Applications\ApplicationResource;
use App\Services\ApplicationCrmService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditApplication extends EditRecord
{
    protected static string $resource = ApplicationResource::class;

    private ?ApplicationStatus $originalStatus = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->originalStatus = ApplicationStatus::tryFrom($data['status'] ?? '');

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $newStatus = $record->status;

        if ($this->originalStatus && $newStatus !== $this->originalStatus) {
            $record->update([
                'status_changed_at' => now(),
                'status_changed_by' => auth()->user()?->name ?? 'Unknown',
            ]);

            ApplicationCrmService::sendStatusEmail($record);

            Notification::make()
                ->title('Status updated — notification email sent to applicant')
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

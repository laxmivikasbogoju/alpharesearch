<?php

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Enums\ComplaintStatus;
use App\Filament\Resources\ComplaintResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateComplaint extends CreateRecord
{
    protected static string $resource = ComplaintResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['status' => ComplaintStatus::Received, 'assigned_to' => Filament::auth()->id()];
    }

    protected function afterCreate(): void
    {
        $this->record->forceFill(['acknowledged_at' => now()])->save();
        \Illuminate\Support\Facades\Mail::to($this->record->email)->queue(new \App\Mail\ComplaintAcknowledgedMail($this->record));

        $this->record->updates()->create([
            'status' => ComplaintStatus::Received,
            'note' => 'Complaint logged by staff (source: '.($this->record->source).').',
            'visible_to_client' => true,
            'created_by' => Filament::auth()->id(),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}

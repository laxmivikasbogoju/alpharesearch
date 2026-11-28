<?php

namespace App\Filament\Resources\RecommendationResource\Pages;

use App\Enums\RecommendationStatus;
use App\Filament\Resources\RecommendationResource;
use App\Models\Recommendation;
use App\Services\RecommendationService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Creates a DRAFT. Publishing is a separate, explicit action on the view page. */
class CreateRecommendation extends CreateRecord
{
    protected static string $resource = RecommendationResource::class;

    /** @var array<int, string> */
    private array $attachments = [];

    /** @var array<string, string> */
    private array $attachmentNames = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->attachments = (array) ($data['attachments'] ?? []);
        $this->attachmentNames = (array) ($data['attachment_names'] ?? []);
        unset($data['attachments'], $data['attachment_names']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $rec = new Recommendation($data);
        $rec->status = RecommendationStatus::Open;
        $rec->created_by = Filament::auth()->id();
        $rec->save();

        return $rec;
    }

    protected function afterCreate(): void
    {
        $service = app(RecommendationService::class);
        foreach ($this->attachments as $path) {
            $service->attachFile($this->record, Filament::auth()->user(), $path, $this->attachmentNames[$path] ?? null);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft saved. Review it, then click Publish.';
    }
}

<?php

namespace App\Filament\Resources\RecommendationResource\Pages;

use App\Filament\Resources\RecommendationResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/** Drafts only. Published or withdrawn recommendations are immutable. */
class EditRecommendation extends EditRecord
{
    protected static string $resource = RecommendationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->isPublished() || $this->record->trashed()) {
            Notification::make()->title('Published recommendations cannot be edited. Add an update instead.')->warning()->send();
            $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record]));
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}

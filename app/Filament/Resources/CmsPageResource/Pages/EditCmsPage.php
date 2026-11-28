<?php

namespace App\Filament\Resources\CmsPageResource\Pages;

use App\Filament\Resources\CmsPageResource;
use App\Support\HtmlSanitizer;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCmsPage extends EditRecord
{
    protected static string $resource = CmsPageResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var \App\Models\CmsPage $record */
        $record->fill([
            ...$data,
            'body' => HtmlSanitizer::clean($data['body'] ?? ''),
            'updated_by' => Filament::auth()->id(),
        ]);
        $record->changeNote = $this->data['change_note'] ?? null;
        $record->save();

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Saved as version '.$this->record->version;
    }
}

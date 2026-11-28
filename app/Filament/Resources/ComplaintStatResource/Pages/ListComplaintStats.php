<?php

namespace App\Filament\Resources\ComplaintStatResource\Pages;

use App\Filament\Resources\ComplaintStatResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListComplaintStats extends ListRecords
{
    protected static string $resource = ComplaintStatResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}

<?php

namespace App\Filament\Resources\ComplaintStatResource\Pages;

use App\Filament\Resources\ComplaintStatResource;
use Filament\Resources\Pages\EditRecord;

class EditComplaintStat extends EditRecord
{
    protected static string $resource = ComplaintStatResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

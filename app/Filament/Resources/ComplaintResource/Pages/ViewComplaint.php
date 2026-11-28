<?php

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Enums\ComplaintStatus;
use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewComplaint extends ViewRecord
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Complaint $c */
        $c = $this->record;

        return [
            Actions\Action::make('update')
                ->label('Add update / change status')
                ->icon('heroicon-o-pencil-square')
                ->fillForm(fn () => ['status' => $c->status->value, 'visible_to_client' => true, 'resolution' => $c->resolution])
                ->form([
                    Forms\Components\Select::make('status')->options(ComplaintStatus::class)->required()->live(),
                    Forms\Components\Textarea::make('note')->required()->rows(3)->maxLength(5000),
                    Forms\Components\Textarea::make('resolution')->rows(3)->maxLength(5000)
                        ->helperText('Required to resolve or close. Shown to the client.')
                        ->requiredIf('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Closed->value]),
                    Forms\Components\Toggle::make('visible_to_client')->label('Visible to client (and email them)')->default(true),
                ])
                ->action(function (array $data) use ($c) {
                    try {
                        $status = $data['status'] instanceof ComplaintStatus ? $data['status'] : ComplaintStatus::from($data['status']);
                        app(ComplaintService::class)->addUpdate($c, Filament::auth()->user(), $data['note'], $status, (bool) $data['visible_to_client'], $data['resolution'] ?? null);
                        Notification::make()->title('Complaint updated')->success()->send();
                        $this->record->refresh();
                    } catch (Throwable $e) {
                        Notification::make()->title('Could not update')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}

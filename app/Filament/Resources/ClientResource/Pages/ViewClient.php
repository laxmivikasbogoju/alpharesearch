<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Enums\KraStatus;
use App\Filament\Resources\ClientResource;
use App\Models\User;
use App\Services\Kra\KraStatusManager;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewClient extends ViewRecord
{
    protected static string $resource = ClientResource::class;

    protected function getHeaderActions(): array
    {
        /** @var User $client */
        $client = $this->record;

        return [
            Actions\Action::make('kra')
                ->label('Set KYC status')
                ->icon('heroicon-o-identification')
                ->visible(fn () => $client->hasSubmittedKyc())
                ->mountUsing(function (Forms\ComponentContainer $form) use ($client) {
                    activity('security')->performedOn($client)->causedBy(Filament::auth()->user())->log('Full PAN viewed (KYC check)');
                    $form->fill(['status' => $client->kra_status->value, 'remarks' => $client->kra_remarks]);
                })
                ->modalDescription(fn () => 'Look up PAN '.$client->pan.' on the KRA portal (CVL / NDML / CAMS / DotEx / KFintech), then record the result.')
                ->form([
                    Forms\Components\Select::make('status')->options(KraStatus::class)->required(),
                    Forms\Components\Textarea::make('remarks')->rows(3)->maxLength(1000)
                        ->helperText('Required for Rejected / Not found. Visible to the client.')
                        ->requiredIf('status', [KraStatus::Rejected->value, KraStatus::NotFound->value]),
                ])
                ->action(function (array $data) use ($client) {
                    $status = $data['status'] instanceof KraStatus ? $data['status'] : KraStatus::from($data['status']);
                    app(KraStatusManager::class)->mark($client, $status, Filament::auth()->user(), $data['remarks'] ?? null);
                    Notification::make()->title('KYC status updated: '.$status->getLabel())->success()->send();
                    $this->refreshFormData(['kra_status', 'kra_remarks', 'kra_checked_at']);
                }),

            Actions\Action::make('revealPan')
                ->label('Show full PAN')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->visible(fn () => $client->hasSubmittedKyc())
                ->requiresConfirmation()
                ->modalDescription('Viewing the full PAN is recorded in the audit log.')
                ->action(function () use ($client) {
                    activity('security')->performedOn($client)->causedBy(Filament::auth()->user())->log('Full PAN viewed');
                    Notification::make()->title('PAN: '.$client->pan)->persistent()->info()->send();
                }),

            Actions\Action::make('deactivate')
                ->label('Deactivate account')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn () => $client->is_active)
                ->requiresConfirmation()
                ->modalDescription('The client is signed out immediately and cannot log in until reactivated. Records are retained.')
                ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                ->action(fn (array $data) => $this->setActive($client, false, $data['reason'])),

            Actions\Action::make('activate')
                ->label('Activate account')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => ! $client->is_active)
                ->requiresConfirmation()
                ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                ->action(fn (array $data) => $this->setActive($client, true, $data['reason'])),
        ];
    }

    private function setActive(User $client, bool $active, string $reason): void
    {
        DB::transaction(function () use ($client, $active, $reason) {
            $client->forceFill(['is_active' => $active])->save();
            if (! $active) {
                // End all of the client's sessions (database session driver).
                DB::table('sessions')->where('user_id', $client->id)->delete();
            }
            activity('users')->performedOn($client)->causedBy(Filament::auth()->user())
                ->withProperties(['reason' => $reason])->log($active ? 'Account activated' : 'Account deactivated');
        });

        Notification::make()->title($active ? 'Account activated' : 'Account deactivated')->success()->send();
        $this->refreshFormData(['is_active']);
    }
}

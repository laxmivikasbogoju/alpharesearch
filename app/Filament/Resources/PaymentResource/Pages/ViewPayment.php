<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Payment $p */
        $p = $this->record;

        return [
            Actions\Action::make('receipt')->label('View receipt')->icon('heroicon-o-paper-clip')->color('gray')
                ->visible(fn () => (bool) $p->screenshot_path)
                ->url(route('filament.admin.files.payment-proof', $p), shouldOpenInNewTab: true),
            Actions\Action::make('invoice')->label('Download invoice')->icon('heroicon-o-document-arrow-down')->color('gray')
                ->visible(fn () => $p->isVerified())
                ->url(fn () => route('filament.admin.files.invoice', $p), shouldOpenInNewTab: true),
            Actions\Action::make('verify')->label('Verify')->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn () => $p->isPending())
                ->requiresConfirmation()
                ->modalHeading('Verify payment '.$p->reference_id.'?')
                ->modalDescription(fn () => PaymentResource::verifyDescription($p))
                ->action(function () use ($p) {
                    PaymentResource::doVerify($p);
                    $this->record->refresh();
                }),
            Actions\Action::make('reject')->label('Reject')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn () => $p->isPending())
                ->form([Forms\Components\Textarea::make('reason')->label('Reason (sent to the client)')->required()->minLength(5)->maxLength(1000)])
                ->action(function (array $data) use ($p) {
                    PaymentResource::doReject($p, $data['reason']);
                    $this->record->refresh();
                }),
        ];
    }
}

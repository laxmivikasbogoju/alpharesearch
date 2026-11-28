<?php

namespace App\Filament\Resources\RecommendationResource\Pages;

use App\Enums\RecommendationStatus;
use App\Filament\Resources\RecommendationResource;
use App\Models\Recommendation;
use App\Services\RecommendationService;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewRecommendation extends ViewRecord
{
    protected static string $resource = RecommendationResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Recommendation $rec */
        $rec = $this->record;
        $service = app(RecommendationService::class);

        return [
            Actions\EditAction::make()->visible(fn () => ! $rec->isPublished() && ! $rec->trashed()),

            Actions\Action::make('publish')
                ->label('Publish')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->visible(fn () => ! $rec->isPublished() && ! $rec->trashed())
                ->requiresConfirmation()
                ->modalHeading('Publish this recommendation?')
                ->modalDescription('The publish time is recorded and the call becomes visible to eligible subscribers. Its terms cannot be edited afterwards; only updates can be added.')
                ->form([
                    Forms\Components\Toggle::make('notify')->label('Email eligible subscribers that new research is available')->default(true),
                ])
                ->action(function (array $data) use ($rec, $service) {
                    $service->publish($rec, Filament::auth()->user(), (bool) $data['notify']);
                    Notification::make()->title('Published')->success()->send();
                    $this->refreshFormData(['published_at']);
                }),

            Actions\Action::make('addUpdate')
                ->label('Add update')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->visible(fn () => $rec->isPublished() && ! $rec->trashed())
                ->modalDescription('Updates are appended to the call\'s timeline. The original published terms are never changed.')
                ->form([
                    Forms\Components\Textarea::make('note')->required()->rows(3)->maxLength(5000),
                    Forms\Components\Select::make('status')->label('Change status to')->options(RecommendationStatus::class)->placeholder('No change'),
                    Forms\Components\Fieldset::make('Revised levels (optional)')
                        ->columns(3)
                        ->schema([
                            Forms\Components\TextInput::make('revisions.entry_low')->label('Entry from')->numeric(),
                            Forms\Components\TextInput::make('revisions.entry_high')->label('Entry to')->numeric(),
                            Forms\Components\TextInput::make('revisions.stop_loss')->label('Stop-loss')->numeric(),
                            Forms\Components\TextInput::make('revisions.target1')->label('Target 1')->numeric(),
                            Forms\Components\TextInput::make('revisions.target2')->label('Target 2')->numeric(),
                            Forms\Components\TextInput::make('revisions.horizon')->label('Horizon'),
                        ]),
                    Forms\Components\FileUpload::make('file')->label('Attach PDF (optional)')
                        ->disk('local')->directory('research/tmp')->visibility('private')
                        ->acceptedFileTypes(['application/pdf'])->maxSize(10240)
                        ->storeFileNamesIn('file_name'),
                ])
                ->action(function (array $data) use ($rec, $service) {
                    $service->addUpdate(
                        $rec,
                        Filament::auth()->user(),
                        $data['note'],
                        filled($data['status'] ?? null) ? RecommendationStatus::from($data['status'] instanceof RecommendationStatus ? $data['status']->value : $data['status']) : null,
                        array_filter($data['revisions'] ?? [], fn ($v) => $v !== null && $v !== ''),
                        $data['file'] ?? null,
                        $data['file_name'] ?? null,
                    );
                    Notification::make()->title('Update added')->success()->send();
                }),

            Actions\Action::make('attach')
                ->label('Attach PDF')
                ->icon('heroicon-o-paper-clip')
                ->color('gray')
                ->visible(fn () => ! $rec->isPublished() && ! $rec->trashed())
                ->form([
                    Forms\Components\FileUpload::make('file')->required()
                        ->disk('local')->directory('research/tmp')->visibility('private')
                        ->acceptedFileTypes(['application/pdf'])->maxSize(10240)
                        ->storeFileNamesIn('file_name'),
                ])
                ->action(function (array $data) use ($rec, $service) {
                    $service->attachFile($rec, Filament::auth()->user(), $data['file'], $data['file_name'] ?? null);
                    Notification::make()->title('File attached')->success()->send();
                }),

            Actions\Action::make('withdraw')
                ->label('Withdraw')
                ->icon('heroicon-o-archive-box-x-mark')
                ->color('danger')
                ->visible(fn () => ! $rec->trashed())
                ->requiresConfirmation()
                ->modalDescription('Withdrawn recommendations are hidden from clients but retained permanently for SEBI record keeping. This cannot be undone here.')
                ->form([Forms\Components\Textarea::make('reason')->required()->minLength(5)->maxLength(1000)])
                ->action(function (array $data) use ($rec, $service) {
                    $service->withdraw($rec, Filament::auth()->user(), $data['reason']);
                    Notification::make()->title('Recommendation withdrawn')->success()->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }
}

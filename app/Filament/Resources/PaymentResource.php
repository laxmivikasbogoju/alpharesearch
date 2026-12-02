<?php

namespace App\Filament\Resources;

use App\Enums\KraStatus;
use App\Enums\PaymentStatus;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Services\Payments\PaymentVerificationService;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Clients & payments';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'reference_id';

    public static function getNavigationBadge(): ?string
    {
        $pending = Payment::pending()->count();

        return $pending ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Payment')->columns(3)->schema([
                Infolists\Components\TextEntry::make('reference_id')->fontFamily('mono')->copyable(),
                Infolists\Components\TextEntry::make('method'),
                Infolists\Components\TextEntry::make('status')->badge(),
                Infolists\Components\TextEntry::make('user.name')->label('Client')
                    ->url(fn (Payment $p) => ClientResource::getUrl('view', ['record' => $p->user_id])),
                Infolists\Components\TextEntry::make('user.kra_status')->label('Client KYC')->badge(),
                Infolists\Components\TextEntry::make('plan.name'),
                Infolists\Components\TextEntry::make('paid_on')->date('d M Y'),
                Infolists\Components\TextEntry::make('total')->label('Invoice total')->money('INR'),
                Infolists\Components\TextEntry::make('amount_paid')->label('Amount declared')->money('INR'),
                Infolists\Components\TextEntry::make('created_at')->label('Submitted')->dateTime(),
                Infolists\Components\TextEntry::make('suitability_acknowledged_at')->label('Suitability warning acknowledged')->dateTime()->placeholder('Not applicable'),
                Infolists\Components\TextEntry::make('client_remarks')->placeholder('—')->columnSpanFull(),
            ]),
            Infolists\Components\Section::make('Review')->columns(3)->schema([
                Infolists\Components\TextEntry::make('verifier.name')->label('Reviewed by')->placeholder('—'),
                Infolists\Components\TextEntry::make('verified_at')->label('Reviewed at')->dateTime()->placeholder('—'),
                Infolists\Components\TextEntry::make('invoice_no')->placeholder('—')
                    ->url(fn (Payment $p) => $p->isVerified() ? route('filament.admin.files.invoice', $p) : null, shouldOpenInNewTab: true),
                Infolists\Components\TextEntry::make('rejection_reason')->placeholder('—')->columnSpanFull(),
                Infolists\Components\TextEntry::make('subscription.starts_at')->label('Subscription from')->dateTime('d M Y')->placeholder('—'),
                Infolists\Components\TextEntry::make('subscription.ends_at')->label('Subscription to')->dateTime('d M Y')->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Submitted')->dateTime('d M Y, H:i')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Client')->searchable()->description(fn (Payment $p) => $p->user->email),
                Tables\Columns\TextColumn::make('plan.name'),
                Tables\Columns\TextColumn::make('reference_id')->searchable()->fontFamily('mono')->copyable(),
                Tables\Columns\TextColumn::make('paid_on')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('total')->money('INR')->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('INR')->label('Total')),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\IconColumn::make('screenshot_path')->label('Receipt')->boolean()
                    ->trueIcon('heroicon-o-paper-clip')->falseIcon('heroicon-o-minus')
                    ->url(fn (Payment $p) => $p->screenshot_path ? route('filament.admin.files.payment-proof', $p) : null, shouldOpenInNewTab: true),
                Tables\Columns\TextColumn::make('invoice_no')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('verifier.name')->label('Reviewed by')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(PaymentStatus::class),
                Tables\Filters\SelectFilter::make('plan_id')->relationship('plan', 'name')->label('Plan'),
                Tables\Filters\SelectFilter::make('user_id')->label('Client')
                    ->relationship('user', 'name', fn (Builder $query) => $query->clients())->searchable()->preload(),
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\Select::make('field')->options(['created_at' => 'Submitted', 'paid_on' => 'Paid on', 'verified_at' => 'Reviewed'])->default('created_at'),
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $field = in_array($data['field'] ?? null, ['created_at', 'paid_on', 'verified_at'], true) ? $data['field'] : 'created_at';

                        return $query
                            ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate($field, '>=', $d))
                            ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate($field, '<=', $d));
                    })
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
            ])
            ->headerActions([
                ExportTableAction::make('payments', [
                    'ID' => fn (Payment $p) => $p->id,
                    'Submitted' => fn (Payment $p) => $p->created_at,
                    'Client' => fn (Payment $p) => $p->user->name,
                    'Client email' => fn (Payment $p) => $p->user->email,
                    'Plan' => fn (Payment $p) => $p->plan->name,
                    'Method' => fn (Payment $p) => $p->method,
                    'Reference ID' => fn (Payment $p) => $p->reference_id,
                    'Paid on' => fn (Payment $p) => $p->paid_on?->format('Y-m-d'),
                    'Fee' => fn (Payment $p) => $p->amount,
                    'GST' => fn (Payment $p) => $p->gst,
                    'Total' => fn (Payment $p) => $p->total,
                    'Amount declared' => fn (Payment $p) => $p->amount_paid,
                    'Status' => fn (Payment $p) => $p->status,
                    'Reviewed by' => fn (Payment $p) => $p->verifier?->name,
                    'Reviewed at' => fn (Payment $p) => $p->verified_at,
                    'Invoice no' => fn (Payment $p) => $p->invoice_no,
                    'Rejection reason' => fn (Payment $p) => $p->rejection_reason,
                ]),
            ])
            ->actions([
                static::verifyAction(),
                static::rejectAction(),
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function verifyAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('verify')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Payment $p) => $p->isPending())
            ->requiresConfirmation()
            ->modalHeading(fn (Payment $p) => 'Verify payment '.$p->reference_id.'?')
            ->modalDescription(fn (Payment $p) => static::verifyDescription($p))
            ->action(fn (Payment $p) => static::doVerify($p));
    }

    public static function verifyDescription(Payment $p): string
    {
        return 'Confirm you matched '.$p->reference_id.' for '.inr($p->total).' in the CeFCoM statement. '
            .'This activates the subscription, issues an invoice and emails the client.'
            .($p->user->kra_status !== KraStatus::Verified ? ' WARNING: this client\'s KYC is not verified.' : '')
            .((float) $p->amount_paid !== (float) $p->total ? ' WARNING: declared amount differs from invoice total.' : '');
    }

    public static function doVerify(Payment $p): void
    {
        try {
            $sub = app(PaymentVerificationService::class)->verify($p, Filament::auth()->user());
            Notification::make()->title('Payment verified')
                ->body('Subscription active until '.$sub->ends_at->format('d M Y').'.')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Could not verify')->body($e->getMessage())->danger()->send();
        }
    }

    public static function doReject(Payment $p, string $reason): void
    {
        try {
            app(PaymentVerificationService::class)->reject($p, Filament::auth()->user(), $reason);
            Notification::make()->title('Payment rejected')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Could not reject')->body($e->getMessage())->danger()->send();
        }
    }

    public static function rejectAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('reject')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Payment $p) => $p->isPending())
            ->form([
                Forms\Components\Textarea::make('reason')->label('Reason (sent to the client)')->required()->minLength(5)->maxLength(1000),
            ])
            ->action(fn (Payment $p, array $data) => static::doReject($p, $data['reason']));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

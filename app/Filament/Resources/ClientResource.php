<?php

namespace App\Filament\Resources;

use App\Enums\KraStatus;
use App\Enums\RiskCategory;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\ClientResource\Pages;
use App\Filament\Resources\ClientResource\RelationManagers;
use App\Models\User;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Clients (users with role=client). Read-only profile; admin actions are explicit and audited. */
class ClientResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'clients';

    protected static ?string $modelLabel = 'client';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Clients & payments';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->clients();
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'mobile'];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = User::clients()->where('kra_status', KraStatus::Pending)->whereNotNull('pan_hash')->count();

        return $pending ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'KYC pending review';
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Profile')->columns(3)->schema([
                Infolists\Components\TextEntry::make('name'),
                Infolists\Components\TextEntry::make('email')->copyable(),
                Infolists\Components\TextEntry::make('mobile')->placeholder('—')
                    ->suffix(fn (User $u) => $u->mobile_verified_at ? ' (verified)' : ''),
                Infolists\Components\TextEntry::make('dob')->label('Date of birth')->placeholder('—'),
                Infolists\Components\TextEntry::make('address')->placeholder('—')->columnSpan(2),
                Infolists\Components\IconEntry::make('is_active')->label('Account active')->boolean(),
                Infolists\Components\TextEntry::make('email_verified_at')->label('Email verified')->dateTime()->placeholder('Not verified'),
                Infolists\Components\TextEntry::make('created_at')->label('Registered')->dateTime(),
                Infolists\Components\TextEntry::make('last_login_at')->dateTime()->placeholder('Never')
                    ->suffix(fn (User $u) => $u->last_login_ip ? ' from '.$u->last_login_ip : ''),
                Infolists\Components\TextEntry::make('onboarded_at')->label('Onboarding completed')->dateTime()->placeholder('Incomplete'),
            ]),
            Infolists\Components\Section::make('KYC via KRA')->columns(3)->schema([
                Infolists\Components\TextEntry::make('masked_pan')->label('PAN')->placeholder('Not submitted')->fontFamily('mono'),
                Infolists\Components\TextEntry::make('kra_status')->badge(),
                Infolists\Components\TextEntry::make('kra_checked_at')->label('Checked')->dateTime()->placeholder('—'),
                Infolists\Components\TextEntry::make('kra_remarks')->label('Remarks')->placeholder('—')->columnSpanFull(),
            ]),
            Infolists\Components\Section::make('Risk profile')->columns(3)->schema([
                Infolists\Components\TextEntry::make('risk_category')->badge()->placeholder('Not assessed'),
                Infolists\Components\TextEntry::make('latestRiskProfile.score')->label('Score')->placeholder('—'),
                Infolists\Components\TextEntry::make('latestRiskProfile.created_at')->label('Assessed')->dateTime()->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->weight('bold')
                    ->description(fn (User $u) => $u->email),
                Tables\Columns\TextColumn::make('email')->searchable()->hidden(),
                Tables\Columns\TextColumn::make('mobile')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('kra_status')->label('KYC')->badge(),
                Tables\Columns\TextColumn::make('risk_category')->label('Risk')->badge()->placeholder('—'),
                Tables\Columns\IconColumn::make('subscribed')->label('Subscribed')->boolean()
                    ->state(fn (User $u) => $u->hasActiveSubscription()),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
                Tables\Columns\TextColumn::make('last_login_at')->dateTime('d M Y, H:i')->sortable()->placeholder('Never')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('Registered')->date('d M Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('kra_status')->label('KYC status')->options(KraStatus::class),
                Tables\Filters\SelectFilter::make('risk_category')->options(RiskCategory::class),
                Tables\Filters\TernaryFilter::make('is_active')->label('Account active'),
                Tables\Filters\TernaryFilter::make('subscribed')->label('Active subscription')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('subscriptions', fn ($s) => $s->currentlyActive()),
                        false: fn (Builder $query) => $query->whereDoesntHave('subscriptions', fn ($s) => $s->currentlyActive()),
                    ),
                Tables\Filters\TernaryFilter::make('kyc_submitted')->label('PAN submitted')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('pan_hash'), false: fn (Builder $query) => $query->whereNull('pan_hash')),
            ])
            ->headerActions([
                ExportTableAction::make('clients', [
                    'ID' => fn (User $u) => $u->id,
                    'Name' => fn (User $u) => $u->name,
                    'Email' => fn (User $u) => $u->email,
                    'Mobile' => fn (User $u) => $u->mobile,
                    'PAN (masked)' => fn (User $u) => $u->masked_pan,
                    'KYC status' => fn (User $u) => $u->kra_status,
                    'Risk category' => fn (User $u) => $u->risk_category,
                    'Active' => fn (User $u) => $u->is_active,
                    'Registered' => fn (User $u) => $u->created_at,
                    'Last login' => fn (User $u) => $u->last_login_at,
                ]),
            ])
            ->actions([Tables\Actions\ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SubscriptionsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\LoginLogsRelationManager::class,
            RelationManagers\ConsentsRelationManager::class,
            RelationManagers\RiskProfilesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'view' => Pages\ViewClient::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

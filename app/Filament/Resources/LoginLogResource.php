<?php

namespace App\Filament\Resources;

use App\Enums\LoginEvent;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\LoginLogResource\Pages;
use App\Models\LoginLog;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Append-only login audit trail (retained ≥ 5 years). No create/edit/delete. */
class LoginLogResource extends Resource
{
    protected static ?string $model = LoginLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Time')->dateTime('d M Y, H:i:s')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('User')->placeholder('—')->searchable(),
                Tables\Columns\TextColumn::make('email_attempted')->label('Email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('event')->badge(),
                Tables\Columns\TextColumn::make('reason')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('guard')->badge()->color(fn ($state) => $state === 'admin' ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('ip')->label('IP')->searchable(),
                Tables\Columns\TextColumn::make('browser')->placeholder('—'),
                Tables\Columns\TextColumn::make('os')->label('OS')->placeholder('—'),
                Tables\Columns\TextColumn::make('device')->placeholder('—'),
                Tables\Columns\TextColumn::make('user_agent')->limit(40)->tooltip(fn ($record) => $record->user_agent)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')->options(LoginEvent::class)->multiple(),
                Tables\Filters\SelectFilter::make('guard')->options(['web' => 'Client portal', 'admin' => 'Admin console']),
                Tables\Filters\Filter::make('created_at')
                    ->form([Forms\Components\DatePicker::make('from'), Forms\Components\DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->headerActions([
                ExportTableAction::make('login-logs', [
                    'Time' => fn (LoginLog $l) => $l->created_at,
                    'User ID' => fn (LoginLog $l) => $l->user_id,
                    'User' => fn (LoginLog $l) => $l->user?->name,
                    'Email attempted' => fn (LoginLog $l) => $l->email_attempted,
                    'Event' => fn (LoginLog $l) => $l->event,
                    'Reason' => fn (LoginLog $l) => $l->reason,
                    'Guard' => fn (LoginLog $l) => $l->guard,
                    'IP' => fn (LoginLog $l) => $l->ip,
                    'Browser' => fn (LoginLog $l) => $l->browser,
                    'OS' => fn (LoginLog $l) => $l->os,
                    'Device' => fn (LoginLog $l) => $l->device,
                    'User agent' => fn (LoginLog $l) => $l->user_agent,
                ]),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListLoginLogs::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}

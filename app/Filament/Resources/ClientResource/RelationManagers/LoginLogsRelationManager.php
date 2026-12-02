<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Read-only: records are created by the client or by audited services, never edited here. */
class LoginLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'loginLogs';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('event')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, H:i:s')->label('Time'),
                Tables\Columns\TextColumn::make('event')->badge(),
                Tables\Columns\TextColumn::make('reason')->placeholder('—'),
                Tables\Columns\TextColumn::make('guard'),
                Tables\Columns\TextColumn::make('ip')->label('IP'),
                Tables\Columns\TextColumn::make('browser')->placeholder('—'),
                Tables\Columns\TextColumn::make('os')->label('OS')->placeholder('—'),
                Tables\Columns\TextColumn::make('device')->placeholder('—'),
            ])
            ->actions([
            ]);
    }
}

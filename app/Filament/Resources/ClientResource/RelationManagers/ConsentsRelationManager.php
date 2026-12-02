<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Read-only: records are created by the client or by audited services, never edited here. */
class ConsentsRelationManager extends RelationManager
{
    protected static string $relationship = 'consents';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document')
            ->defaultSort('accepted_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('document')->formatStateUsing(fn ($state) => \App\Models\Consent::REQUIRED_DOCUMENTS[$state] ?? $state),
                Tables\Columns\TextColumn::make('version'),
                Tables\Columns\TextColumn::make('accepted_at')->dateTime('d M Y, H:i'),
                Tables\Columns\TextColumn::make('ip')->label('IP'),
            ])
            ->actions([
            ]);
    }
}

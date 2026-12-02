<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Read-only: records are created by the client or by audited services, never edited here. */
class RiskProfilesRelationManager extends RelationManager
{
    protected static string $relationship = 'riskProfiles';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('category')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, H:i')->label('Assessed'),
                Tables\Columns\TextColumn::make('category')->badge(),
                Tables\Columns\TextColumn::make('score'),
                Tables\Columns\TextColumn::make('questionnaire_version')->label('Version'),
                Tables\Columns\TextColumn::make('answers')->label('Answers')->wrap()
                    ->formatStateUsing(fn ($record) => collect($record->answers)->map(fn ($v, $k) => "$k: $v")->join(', ')),
            ])
            ->actions([
            ]);
    }
}

<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Read-only: records are created by the client or by audited services, never edited here. */
class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('plan_id')
            ->defaultSort('ends_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('plan.name'),
                Tables\Columns\TextColumn::make('starts_at')->dateTime('d M Y'),
                Tables\Columns\TextColumn::make('ends_at')->dateTime('d M Y'),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('payment.reference_id')->label('Payment ref'),
            ])
            ->actions([
            ]);
    }
}

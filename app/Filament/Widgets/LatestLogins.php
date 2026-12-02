<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\LoginLogResource;
use App\Models\LoginLog;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestLogins extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Last 10 login events';

    public function table(Table $table): Table
    {
        return $table
            ->query(LoginLog::query()->with('user')->latest('created_at')->limit(10))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Time')->dateTime('d M, H:i:s'),
                Tables\Columns\TextColumn::make('email_attempted')->label('Email'),
                Tables\Columns\TextColumn::make('event')->badge(),
                Tables\Columns\TextColumn::make('reason')->placeholder('—'),
                Tables\Columns\TextColumn::make('guard')->badge()->color(fn ($state) => $state === 'admin' ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('ip')->label('IP'),
                Tables\Columns\TextColumn::make('browser')->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('all')->label('View all')->url(LoginLogResource::getUrl('index'))->link(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\CmsPageResource\RelationManagers;

use App\Models\CmsPageVersion;
use App\Support\HtmlSanitizer;
use Filament\Facades\Filament;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Immutable version history. "Restore" creates a NEW version with the old content. */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static ?string $title = 'Version history';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('version')->prefix('v'),
            Infolists\Components\TextEntry::make('created_at')->dateTime(),
            Infolists\Components\TextEntry::make('author.name')->label('By')->placeholder('Seeder'),
            Infolists\Components\TextEntry::make('change_note')->placeholder('—'),
            Infolists\Components\TextEntry::make('title')->columnSpanFull(),
            Infolists\Components\TextEntry::make('body')->html()->columnSpanFull()
                ->formatStateUsing(fn ($state) => HtmlSanitizer::clean($state)),
        ])->columns(4);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->defaultSort('version', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('version')->prefix('v'),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, H:i'),
                Tables\Columns\TextColumn::make('author.name')->label('By')->placeholder('Seeder'),
                Tables\Columns\TextColumn::make('change_note')->placeholder('—')->wrap(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->modalWidth('5xl'),
                Tables\Actions\Action::make('restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->requiresConfirmation()
                    ->modalDescription('Creates a new version with this version\'s content. Clients will need to re-accept if this is a consent document.')
                    ->visible(fn (CmsPageVersion $v) => $v->version !== $this->getOwnerRecord()->version)
                    ->action(function (CmsPageVersion $v) {
                        $page = $this->getOwnerRecord();
                        $page->fill(['title' => $v->title, 'body' => $v->body, 'updated_by' => Filament::auth()->id()]);
                        $page->changeNote = 'Restored from v'.$v->version;
                        $page->save();
                        Notification::make()->title('Restored as v'.$page->version)->success()->send();
                    }),
            ]);
    }
}

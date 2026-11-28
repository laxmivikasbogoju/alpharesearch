<?php

namespace App\Filament\Resources;

use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\ActivityResource\Pages;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/** Read-only audit log (spatie/laravel-activitylog): who, what, which record, old → new values, IP, when. */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?string $modelLabel = 'audit entry';

    protected static ?string $slug = 'audit-log';

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->columns(3)->schema([
            Infolists\Components\TextEntry::make('created_at')->dateTime('d M Y, H:i:s'),
            Infolists\Components\TextEntry::make('causer.name')->label('By')->placeholder('System'),
            Infolists\Components\TextEntry::make('properties.ip')->label('IP')->placeholder('—'),
            Infolists\Components\TextEntry::make('log_name')->badge(),
            Infolists\Components\TextEntry::make('description'),
            Infolists\Components\TextEntry::make('subject')->label('Record')
                ->state(fn (Activity $a) => $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : '—'),
            Infolists\Components\TextEntry::make('changes')->label('Changes (old → new)')->columnSpanFull()->html()
                ->state(fn (Activity $a) => static::renderChanges($a)),
            Infolists\Components\TextEntry::make('extra')->label('Other details')->columnSpanFull()
                ->state(fn (Activity $a) => collect($a->properties)->except(['attributes', 'old', 'ip'])->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->join(' · ') ?: '—'),
        ]);
    }

    public static function renderChanges(Activity $a): string
    {
        $new = (array) ($a->properties['attributes'] ?? []);
        $old = (array) ($a->properties['old'] ?? []);
        if (! $new && ! $old) {
            return '—';
        }

        $rows = collect(array_unique([...array_keys($old), ...array_keys($new)]))->map(function ($key) use ($old, $new) {
            $fmt = fn ($v) => e(is_scalar($v) || $v === null ? (string) ($v ?? '∅') : json_encode($v));

            return '<tr><td class="pr-4 font-medium">'.e($key).'</td><td class="pr-4 text-danger-600">'.$fmt($old[$key] ?? null)
                .'</td><td class="text-success-600">'.$fmt($new[$key] ?? null).'</td></tr>';
        })->join('');

        return '<table class="text-sm"><thead><tr><th class="pr-4 text-left">Field</th><th class="pr-4 text-left">Old</th><th class="text-left">New</th></tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('When')->dateTime('d M Y, H:i:s')->sortable(),
                Tables\Columns\TextColumn::make('causer.name')->label('By')->placeholder('System'),
                Tables\Columns\TextColumn::make('log_name')->badge()->label('Area'),
                Tables\Columns\TextColumn::make('description')->searchable(),
                Tables\Columns\TextColumn::make('subject_type')->label('Record')
                    ->formatStateUsing(fn ($state, Activity $a) => $state ? class_basename($state).' #'.$a->subject_id : '—'),
                Tables\Columns\TextColumn::make('properties.ip')->label('IP')->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('log_name')->label('Area')
                    ->options(fn () => Activity::query()->distinct()->pluck('log_name', 'log_name')->filter()->all()),
                Tables\Filters\SelectFilter::make('causer_id')->label('By')
                    ->options(fn () => \App\Models\User::admins()->pluck('name', 'id')->all()),
                Tables\Filters\Filter::make('created_at')
                    ->form([Forms\Components\DatePicker::make('from'), Forms\Components\DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->headerActions([
                ExportTableAction::make('audit-log', [
                    'When' => fn (Activity $a) => $a->created_at,
                    'By' => fn (Activity $a) => $a->causer?->name,
                    'Area' => fn (Activity $a) => $a->log_name,
                    'Description' => fn (Activity $a) => $a->description,
                    'Record' => fn (Activity $a) => $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : null,
                    'IP' => fn (Activity $a) => $a->properties['ip'] ?? null,
                    'Old' => fn (Activity $a) => json_encode($a->properties['old'] ?? null),
                    'New' => fn (Activity $a) => json_encode($a->properties['attributes'] ?? null),
                ]),
            ])
            ->actions([Tables\Actions\ViewAction::make()->modalWidth('4xl')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListActivities::route('/')];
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

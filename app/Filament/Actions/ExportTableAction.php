<?php

namespace App\Filament\Actions;

use App\Support\TabularExport;
use Closure;
use Filament\Forms\Components\Radio;
use Filament\Tables\Actions\Action;
use Filament\Tables\Contracts\HasTable;

/**
 * Header action: export the table's current filtered + sorted rows to CSV or Excel, synchronously.
 *
 * ExportTableAction::make('payments', ['Date' => fn ($r) => $r->created_at, ...])
 */
class ExportTableAction
{
    /** @param array<string, Closure> $columns heading => fn(Model $record): mixed */
    public static function make(string $basename, array $columns): Action
    {
        return Action::make('export')
            ->label('Export')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->form([
                Radio::make('format')->options(['csv' => 'CSV', 'xlsx' => 'Excel (.xlsx)'])->default('csv')->required()->inline(),
            ])
            ->action(function (array $data, HasTable $livewire) use ($basename, $columns) {
                $query = $livewire->getFilteredSortedTableQuery();

                activity('exports')->withProperties([
                    'export' => $basename, 'format' => $data['format'], 'rows' => (clone $query)->count(),
                ])->log('Data exported');

                $rows = (function () use ($query, $columns) {
                    foreach ($query->lazy(500) as $record) {
                        yield array_map(fn (Closure $c) => $c($record), array_values($columns));
                    }
                })();

                return TabularExport::download($basename, array_keys($columns), $rows, $data['format']);
            });
    }
}

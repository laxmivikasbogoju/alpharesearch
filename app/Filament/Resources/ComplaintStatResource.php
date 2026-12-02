<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComplaintStatResource\Pages;
use App\Models\ComplaintStat;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** The monthly complaints disclosure shown publicly. Usually generated; manual edits are flagged. */
class ComplaintStatResource extends Resource
{
    protected static ?string $model = ComplaintStat::class;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Complaint stats (public)';

    protected static ?string $modelLabel = 'monthly complaint stat';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()
                ->description('Saving here marks the month as manually edited; regeneration will then skip it unless you choose to overwrite.')
                ->columns(3)->schema([
                    Forms\Components\DatePicker::make('month')->required()->displayFormat('M Y')
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn ($state) => \Illuminate\Support\Carbon::parse($state)->startOfMonth()->toDateString()),
                    Forms\Components\TextInput::make('pending_at_start')->numeric()->integer()->minValue(0)->required(),
                    Forms\Components\TextInput::make('received')->numeric()->integer()->minValue(0)->required(),
                    Forms\Components\TextInput::make('resolved')->numeric()->integer()->minValue(0)->required(),
                    Forms\Components\TextInput::make('pending_at_end')->numeric()->integer()->minValue(0)->required(),
                    Forms\Components\TextInput::make('pending_over_3_months')->numeric()->integer()->minValue(0)->required()->default(0),
                    Forms\Components\TextInput::make('avg_resolution_days')->numeric()->minValue(0),
                    Forms\Components\Hidden::make('is_manual')->default(true)->dehydrateStateUsing(fn () => true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('month', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('month')->date('M Y')->sortable(),
                Tables\Columns\TextColumn::make('pending_at_start')->label('Pending at start'),
                Tables\Columns\TextColumn::make('received'),
                Tables\Columns\TextColumn::make('resolved'),
                Tables\Columns\TextColumn::make('pending_at_end')->label('Pending at end'),
                Tables\Columns\TextColumn::make('pending_over_3_months')->label('> 3 months'),
                Tables\Columns\TextColumn::make('avg_resolution_days')->label('Avg days')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_manual')->label('Manual')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->since()->label('Updated'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplaintStats::route('/'),
            'create' => Pages\CreateComplaintStat::route('/create'),
            'edit' => Pages\EditComplaintStat::route('/{record}/edit'),
        ];
    }
}

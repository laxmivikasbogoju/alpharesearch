<?php

namespace App\Filament\Resources;

use App\Enums\RecommendationAction;
use App\Enums\RecommendationStatus;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\RecommendationResource\Pages;
use App\Models\Plan;
use App\Models\Recommendation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RecommendationResource extends Resource
{
    protected static ?string $model = Recommendation::class;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'Research';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'instrument';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Call details')
                ->description('Drafts can be edited freely. Once published, the call is frozen; later changes are recorded as updates.')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('plan_id')
                        ->label('Plan')
                        ->relationship('plan', 'name', fn (Builder $query) => $query->where('is_active', true))
                        ->placeholder('All plans in the segment')
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                            if ($state && ($plan = Plan::find($state))) {
                                $set('segment', $plan->segment);
                            }
                        }),
                    Forms\Components\Select::make('segment')->options(Plan::SEGMENTS)->required(),
                    Forms\Components\Select::make('exchange')->options(Recommendation::EXCHANGES)->required()->default('NSE'),
                    Forms\Components\TextInput::make('instrument')->required()->maxLength(100)->placeholder('e.g. RELIANCE or NIFTY 24500 CE'),
                    Forms\Components\Select::make('action')->options(RecommendationAction::class)->required(),
                    Forms\Components\TextInput::make('horizon')->label('Time horizon')->maxLength(50)->placeholder('e.g. 2–6 weeks'),
                    Forms\Components\TextInput::make('entry_low')->label('Entry from (₹)')->numeric()->minValue(0),
                    Forms\Components\TextInput::make('entry_high')->label('Entry to (₹)')->numeric()->minValue(0)->gte('entry_low'),
                    Forms\Components\TextInput::make('stop_loss')->label('Stop-loss (₹)')->numeric()->minValue(0),
                    Forms\Components\TextInput::make('target1')->label('Target 1 (₹)')->numeric()->minValue(0),
                    Forms\Components\TextInput::make('target2')->label('Target 2 (₹)')->numeric()->minValue(0),
                ]),
            Forms\Components\Section::make('Research')
                ->schema([
                    Forms\Components\Textarea::make('rationale')->rows(8)->required()->maxLength(20000),
                    Forms\Components\Textarea::make('risk_disclosure')
                        ->label('Call-specific disclosure (optional)')
                        ->helperText('E.g. any holding by the RA/associates in this security. The standard disclosure footer is always added.')
                        ->rows(2)->maxLength(2000),
                    Forms\Components\FileUpload::make('attachments')
                        ->label('Research report (PDF)')
                        ->multiple()
                        ->disk('local')
                        ->directory('research/tmp')
                        ->visibility('private')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->maxFiles(5)
                        ->storeFileNamesIn('attachment_names')
                        ->helperText('PDF only, up to 10 MB each. Stored privately; clients download through an authorised link.')
                        ->visibleOn('create'),
                ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()
                ->columns(4)
                ->schema([
                    Infolists\Components\TextEntry::make('instrument')->weight('bold')->size('lg'),
                    Infolists\Components\TextEntry::make('action')->badge(),
                    Infolists\Components\TextEntry::make('status')->badge(),
                    Infolists\Components\TextEntry::make('published_at')->dateTime('d M Y, h:i A')->placeholder('Draft (not published)'),
                    Infolists\Components\TextEntry::make('exchange'),
                    Infolists\Components\TextEntry::make('segment')->formatStateUsing(fn ($state) => Plan::SEGMENTS[$state] ?? $state),
                    Infolists\Components\TextEntry::make('plan.name')->placeholder('All plans in segment'),
                    Infolists\Components\TextEntry::make('horizon')->placeholder('—'),
                    Infolists\Components\TextEntry::make('entry_low')->label('Entry from')->money('INR')->placeholder('—'),
                    Infolists\Components\TextEntry::make('entry_high')->label('Entry to')->money('INR')->placeholder('—'),
                    Infolists\Components\TextEntry::make('target1')->money('INR')->placeholder('—'),
                    Infolists\Components\TextEntry::make('target2')->money('INR')->placeholder('—'),
                    Infolists\Components\TextEntry::make('stop_loss')->money('INR')->placeholder('—'),
                    Infolists\Components\TextEntry::make('author.name')->label('Created by'),
                    Infolists\Components\TextEntry::make('deleted_at')->label('Withdrawn')->dateTime()->visible(fn ($record) => $record->trashed()),
                    Infolists\Components\TextEntry::make('delete_reason')->label('Withdrawal reason')->visible(fn ($record) => $record->trashed()),
                    Infolists\Components\TextEntry::make('rationale')->columnSpanFull()->prose(),
                    Infolists\Components\TextEntry::make('risk_disclosure')->label('Call-specific disclosure')->columnSpanFull()->placeholder('—'),
                ]),
            Infolists\Components\Section::make('Research files')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('files')
                        ->hiddenLabel()
                        ->schema([
                            Infolists\Components\TextEntry::make('original_name')->hiddenLabel()
                                ->url(fn ($record) => route('filament.admin.files.research', $record), shouldOpenInNewTab: true)
                                ->icon('heroicon-o-document'),
                        ])->placeholder('No files'),
                ])->collapsible(),
            Infolists\Components\Section::make('Updates timeline')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('updates')
                        ->hiddenLabel()
                        ->columns(4)
                        ->schema([
                            Infolists\Components\TextEntry::make('created_at')->dateTime('d M Y, h:i A')->label('When'),
                            Infolists\Components\TextEntry::make('type')->badge(),
                            Infolists\Components\TextEntry::make('status')->badge()->placeholder('—'),
                            Infolists\Components\TextEntry::make('author.name')->label('By'),
                            Infolists\Components\TextEntry::make('note')->columnSpanFull(),
                            Infolists\Components\TextEntry::make('changes')->label('Revised levels')->columnSpanFull()
                                ->visible(fn ($record) => ! empty($record->changes))
                                ->state(fn ($record) => collect($record->changes ?? [])
                                    ->map(fn ($c, $f) => str($f)->replace('_', ' ')->title().': '.($c['old'] ?? '—').' → '.($c['new'] ?? '—'))
                                    ->join(' · ')),
                        ])->placeholder('No updates yet'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('published_at')->dateTime('d M Y, H:i')->sortable()->placeholder('Draft')->label('Published'),
                Tables\Columns\TextColumn::make('instrument')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('action')->badge(),
                Tables\Columns\TextColumn::make('plan.name')->placeholder('Segment-wide')->toggleable(),
                Tables\Columns\TextColumn::make('segment')->formatStateUsing(fn ($state) => Plan::SEGMENTS[$state] ?? $state)->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('updates_count')->counts('updates')->label('Updates')->alignCenter(),
                Tables\Columns\IconColumn::make('deleted_at')->label('Withdrawn')->boolean()->trueIcon('heroicon-o-x-circle')->falseIcon('')->trueColor('danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(RecommendationStatus::class),
                Tables\Filters\SelectFilter::make('segment')->options(Plan::SEGMENTS),
                Tables\Filters\SelectFilter::make('plan_id')->relationship('plan', 'name')->label('Plan'),
                Tables\Filters\TernaryFilter::make('published')
                    ->placeholder('All')->trueLabel('Published')->falseLabel('Drafts')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('published_at'),
                        false: fn (Builder $query) => $query->whereNull('published_at'),
                    ),
                Tables\Filters\TrashedFilter::make()->label('Withdrawn'),
            ])
            ->headerActions([
                ExportTableAction::make('recommendations', [
                    'ID' => fn ($r) => $r->id,
                    'Published at' => fn ($r) => $r->published_at,
                    'Instrument' => fn ($r) => $r->instrument,
                    'Exchange' => fn ($r) => $r->exchange,
                    'Segment' => fn ($r) => $r->segment,
                    'Plan' => fn ($r) => $r->plan?->name,
                    'Action' => fn ($r) => $r->action,
                    'Entry from' => fn ($r) => $r->entry_low,
                    'Entry to' => fn ($r) => $r->entry_high,
                    'Target 1' => fn ($r) => $r->target1,
                    'Target 2' => fn ($r) => $r->target2,
                    'Stop-loss' => fn ($r) => $r->stop_loss,
                    'Horizon' => fn ($r) => $r->horizon,
                    'Status' => fn ($r) => $r->status,
                    'Withdrawn at' => fn ($r) => $r->deleted_at,
                    'Withdrawal reason' => fn ($r) => $r->delete_reason,
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(fn (Recommendation $r) => ! $r->isPublished() && ! $r->trashed()),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRecommendations::route('/'),
            'create' => Pages\CreateRecommendation::route('/create'),
            'view' => Pages\ViewRecommendation::route('/{record}'),
            'edit' => Pages\EditRecommendation::route('/{record}/edit'),
        ];
    }
}

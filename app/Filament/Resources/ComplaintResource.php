<?php

namespace App\Filament\Resources;

use App\Enums\ComplaintStatus;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\ComplaintResource\Pages;
use App\Models\Complaint;
use App\Services\ComplaintStatsService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'ticket_no';

    public static function getNavigationBadge(): ?string
    {
        $open = Complaint::open()->count();

        return $open ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /** Manual entry, e.g. a complaint received via SCORES, email or phone. */
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Log a complaint received outside the portal')->columns(2)->schema([
                Forms\Components\Select::make('user_id')->label('Client (if registered)')
                    ->relationship('user', 'name', fn (Builder $query) => $query->clients())->searchable()->preload()
                    ->live()->afterStateUpdated(function (Forms\Set $set, $state) {
                        if ($u = \App\Models\User::find($state)) {
                            $set('name', $u->name);
                            $set('email', $u->email);
                            $set('phone', $u->mobile);
                        }
                    }),
                Forms\Components\Select::make('source')->options(Complaint::SOURCES)->required()->default('direct'),
                Forms\Components\TextInput::make('name')->required()->maxLength(150),
                Forms\Components\TextInput::make('email')->email()->required()->maxLength(150),
                Forms\Components\TextInput::make('phone')->tel()->maxLength(20),
                Forms\Components\DateTimePicker::make('received_at')->required()->default(now())->maxDate(now()),
                Forms\Components\Select::make('category')->options(Complaint::CATEGORIES)->required(),
                Forms\Components\TextInput::make('subject')->required()->maxLength(150),
                Forms\Components\Textarea::make('description')->required()->rows(5)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()->columns(4)->schema([
                Infolists\Components\TextEntry::make('ticket_no')->fontFamily('mono')->copyable(),
                Infolists\Components\TextEntry::make('status')->badge(),
                Infolists\Components\TextEntry::make('source')->formatStateUsing(fn ($state) => Complaint::SOURCES[$state] ?? $state),
                Infolists\Components\TextEntry::make('category')->formatStateUsing(fn ($state) => Complaint::CATEGORIES[$state] ?? $state),
                Infolists\Components\TextEntry::make('name'),
                Infolists\Components\TextEntry::make('email')->copyable(),
                Infolists\Components\TextEntry::make('phone')->placeholder('—'),
                Infolists\Components\TextEntry::make('assignee.name')->label('Assigned to')->placeholder('—'),
                Infolists\Components\TextEntry::make('received_at')->dateTime(),
                Infolists\Components\TextEntry::make('acknowledged_at')->dateTime()->placeholder('—'),
                Infolists\Components\TextEntry::make('resolve_by')->label('Resolve by')
                    ->state(fn (Complaint $c) => $c->received_at->copy()->addDays((int) ra_setting('grievance.resolve_within_days')))
                    ->date('d M Y')
                    ->color(fn (Complaint $c) => ! $c->resolved_at && $c->received_at->copy()->addDays((int) ra_setting('grievance.resolve_within_days'))->isPast() ? 'danger' : null),
                Infolists\Components\TextEntry::make('resolved_at')->dateTime()->placeholder('—'),
                Infolists\Components\TextEntry::make('subject')->columnSpanFull()->weight('bold'),
                Infolists\Components\TextEntry::make('description')->columnSpanFull(),
                Infolists\Components\TextEntry::make('resolution')->columnSpanFull()->placeholder('—'),
            ]),
            Infolists\Components\Section::make('Timeline')->schema([
                Infolists\Components\RepeatableEntry::make('updates')->hiddenLabel()->columns(4)->schema([
                    Infolists\Components\TextEntry::make('created_at')->dateTime('d M Y, H:i')->label('When'),
                    Infolists\Components\TextEntry::make('status')->badge()->placeholder('—'),
                    Infolists\Components\TextEntry::make('author.name')->label('By')->placeholder('System'),
                    Infolists\Components\IconEntry::make('visible_to_client')->label('Client can see')->boolean(),
                    Infolists\Components\TextEntry::make('note')->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('ticket_no')->searchable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('received_at')->dateTime('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn (Complaint $c) => $c->email),
                Tables\Columns\TextColumn::make('subject')->limit(40)->searchable(),
                Tables\Columns\TextColumn::make('source')->formatStateUsing(fn ($state) => Complaint::SOURCES[$state] ?? $state)->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('age')->label('Age (days)')
                    ->state(fn (Complaint $c) => (int) $c->received_at->diffInDays($c->resolved_at ?? now()))
                    ->color(fn (Complaint $c, $state) => ! $c->resolved_at && $state > (int) ra_setting('grievance.resolve_within_days') ? 'danger' : null),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ComplaintStatus::class)->multiple(),
                Tables\Filters\SelectFilter::make('source')->options(Complaint::SOURCES),
                Tables\Filters\SelectFilter::make('category')->options(Complaint::CATEGORIES),
            ])
            ->headerActions([
                Tables\Actions\Action::make('regenerateStats')
                    ->label('Regenerate monthly stats')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Recomputes the public "Monthly Complaints Status" table from complaint records, up to the last completed month. Rows you edited manually are kept unless you tick the box.')
                    ->form([
                        Forms\Components\Toggle::make('include_current')->label('Also compute the current (incomplete) month'),
                        Forms\Components\Toggle::make('overwrite_manual')->label('Overwrite manually edited rows'),
                    ])
                    ->action(function (array $data) {
                        $until = ($data['include_current'] ?? false) ? now() : now()->subMonthNoOverflow();
                        $n = app(ComplaintStatsService::class)->regenerate(null, $until, (bool) ($data['overwrite_manual'] ?? false));
                        activity('complaint_stats')->withProperties(['rows' => $n])->log('Complaint stats regenerated');
                        Notification::make()->title("$n month(s) regenerated")->success()->send();
                    }),
                ExportTableAction::make('complaints', [
                    'Ticket' => fn (Complaint $c) => $c->ticket_no,
                    'Received' => fn (Complaint $c) => $c->received_at,
                    'Source' => fn (Complaint $c) => Complaint::SOURCES[$c->source] ?? $c->source,
                    'Category' => fn (Complaint $c) => Complaint::CATEGORIES[$c->category] ?? $c->category,
                    'Name' => fn (Complaint $c) => $c->name,
                    'Email' => fn (Complaint $c) => $c->email,
                    'Subject' => fn (Complaint $c) => $c->subject,
                    'Status' => fn (Complaint $c) => $c->status,
                    'Acknowledged' => fn (Complaint $c) => $c->acknowledged_at,
                    'Resolved' => fn (Complaint $c) => $c->resolved_at,
                    'Resolution' => fn (Complaint $c) => $c->resolution,
                ]),
            ])
            ->actions([Tables\Actions\ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplaints::route('/'),
            'create' => Pages\CreateComplaint::route('/create'),
            'view' => Pages\ViewComplaint::route('/{record}'),
        ];
    }
}

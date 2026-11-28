<?php

namespace App\Filament\Resources;

use App\Enums\LeadStatus;
use App\Filament\Actions\ExportTableAction;
use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $navigationIcon = 'heroicon-o-phone-arrow-down-left';

    protected static ?string $navigationGroup = 'Clients & payments';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Callback requests';

    public static function getNavigationBadge(): ?string
    {
        $new = Lead::where('status', LeadStatus::New)->count();

        return $new ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Placeholder::make('who')->label('Request')
                    ->content(fn (Lead $l) => $l->name.' · '.$l->phone.($l->email ? ' · '.$l->email : '')),
                Forms\Components\Placeholder::make('when')->label('Received')->content(fn (Lead $l) => $l->created_at->format('d M Y, h:i A')),
                Forms\Components\Placeholder::make('plan')->content(fn (Lead $l) => $l->plan?->name ?? '—'),
                Forms\Components\Placeholder::make('message')->content(fn (Lead $l) => $l->message ?: '—'),
                Forms\Components\Select::make('status')->options(LeadStatus::class)->required(),
                Forms\Components\Textarea::make('admin_notes')->rows(4)->maxLength(5000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, H:i')->sortable()->label('Received'),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('phone')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('email')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('plan.name')->placeholder('—'),
                Tables\Columns\TextColumn::make('message')->limit(40)->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge(),
            ])
            ->filters([Tables\Filters\SelectFilter::make('status')->options(LeadStatus::class)])
            ->headerActions([
                ExportTableAction::make('leads', [
                    'Received' => fn (Lead $l) => $l->created_at,
                    'Name' => fn (Lead $l) => $l->name,
                    'Phone' => fn (Lead $l) => $l->phone,
                    'Email' => fn (Lead $l) => $l->email,
                    'Plan' => fn (Lead $l) => $l->plan?->name,
                    'Message' => fn (Lead $l) => $l->message,
                    'Consent' => fn (Lead $l) => $l->consent,
                    'Status' => fn (Lead $l) => $l->status,
                    'Notes' => fn (Lead $l) => $l->admin_notes,
                ]),
            ])
            ->actions([Tables\Actions\EditAction::make()->label('Update')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

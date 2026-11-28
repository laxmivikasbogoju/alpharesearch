<?php

namespace App\Filament\Resources;

use App\Enums\RiskCategory;
use App\Filament\Resources\PlanResource\Pages;
use App\Models\Plan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Research';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(3)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(100)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                Forms\Components\TextInput::make('slug')->required()->maxLength(100)->unique(ignoreRecord: true)->alphaDash()
                    ->helperText('Used in URLs. Avoid changing after launch.'),
                Forms\Components\Select::make('segment')->options(Plan::SEGMENTS)->required(),
                Forms\Components\TextInput::make('duration_days')->label('Duration (days)')->numeric()->integer()->required()->minValue(1)->maxValue(366)
                    ->helperText('Keep within the advance-fee period SEBI permits.'),
                Forms\Components\TextInput::make('fee')->label('Fee (₹, excl. GST)')->numeric()->required()->minValue(0)->prefix('₹'),
                Forms\Components\TextInput::make('gst_percent')->label('GST %')->numeric()->required()->default(0)->minValue(0)->maxValue(28)
                    ->helperText('0 if not GST-registered.'),
                Forms\Components\Select::make('min_risk_category')->label('Designed for risk profile')
                    ->options(RiskCategory::class)->placeholder('Any')
                    ->helperText('Clients below this level must acknowledge a suitability warning before paying.'),
                Forms\Components\TextInput::make('sort_order')->numeric()->integer()->default(0),
                Forms\Components\Toggle::make('is_active')->label('Active (visible & purchasable)')->default(true)->inline(false),
                Forms\Components\Toggle::make('is_featured')->label('Highlight on website')->inline(false),
                Forms\Components\TextInput::make('tagline')->maxLength(255)->columnSpanFull(),
                Forms\Components\Textarea::make('description')->rows(3)->maxLength(2000)->columnSpanFull(),
                Forms\Components\TagsInput::make('features')->label('What\'s included')->placeholder('Add a line and press Enter')
                    ->helperText('Avoid promising a fixed number of calls or any returns.')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('segment')->formatStateUsing(fn ($state) => Plan::SEGMENTS[$state] ?? $state),
                Tables\Columns\TextColumn::make('duration_days')->label('Days')->alignCenter(),
                Tables\Columns\TextColumn::make('fee')->money('INR'),
                Tables\Columns\TextColumn::make('gst_percent')->label('GST %')->alignCenter(),
                Tables\Columns\TextColumn::make('total_fee')->label('Total')->money('INR'),
                Tables\Columns\TextColumn::make('min_risk_category')->label('For')->badge()->placeholder('Any'),
                Tables\Columns\IconColumn::make('is_active')->boolean()->label('Active'),
                Tables\Columns\TextColumn::make('active_subscriptions')->label('Active subs')
                    ->state(fn (Plan $p) => $p->subscriptions()->currentlyActive()->count())->alignCenter(),
            ])
            ->filters([Tables\Filters\TrashedFilter::make()->label('Archived')])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->label('Archive')
                    ->modalDescription('Archived plans disappear from the website and checkout. Existing subscriptions and invoices are unaffected.'),
                Tables\Actions\RestoreAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CmsPageResource\Pages;
use App\Filament\Resources\CmsPageResource\RelationManagers\VersionsRelationManager;
use App\Models\CmsPage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Disclosures, charter and policies. Every content change creates a new version (history kept). */
class CmsPageResource extends Resource
{
    protected static ?string $model = CmsPage::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Disclosures & policies';

    protected static ?string $modelLabel = 'page';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('title')->required()->maxLength(200),
                Forms\Components\TextInput::make('slug')->disabled()->helperText('Fixed: the public URL depends on it.'),
                Forms\Components\TextInput::make('summary')->maxLength(500)->columnSpanFull(),
                Forms\Components\RichEditor::make('body')
                    ->required()
                    ->columnSpanFull()
                    ->disableToolbarButtons(['attachFiles', 'codeBlock'])
                    ->helperText('Placeholders like [[brand]], [[name]], [[sebi_reg_no]], [[bse_enlistment_no]], [[grievance_officer.email]], [[grievance.resolve_within_days]] are replaced with Settings values on the public site.'),
                Forms\Components\TextInput::make('change_note')
                    ->label('What changed? (saved in version history)')
                    ->maxLength(255)->dehydrated(false)->columnSpanFull(),
                Forms\Components\Toggle::make('show_in_disclosures')->label('Show in website disclosures accordion'),
                Forms\Components\TextInput::make('sort_order')->numeric()->integer(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold')->description(fn (CmsPage $p) => '/'.$p->slug),
                Tables\Columns\TextColumn::make('version')->prefix('v')->alignCenter(),
                Tables\Columns\IconColumn::make('show_in_disclosures')->label('On website')->boolean(),
                Tables\Columns\IconColumn::make('needs_review')->label('Template text')->boolean()
                    ->state(fn (CmsPage $p) => str_contains($p->body, 'REVIEW WITH COMPLIANCE'))
                    ->trueColor('warning')->trueIcon('heroicon-o-exclamation-triangle')->falseIcon('heroicon-o-check-circle'),
                Tables\Columns\TextColumn::make('editor.name')->label('Last edited by')->placeholder('Seeder'),
                Tables\Columns\TextColumn::make('updated_at')->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('open')->label('Open')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (CmsPage $p) => \Illuminate\Support\Facades\Route::has('pages.'.$p->slug) ? route('pages.'.$p->slug) : null, shouldOpenInNewTab: true)
                    ->visible(fn (CmsPage $p) => \Illuminate\Support\Facades\Route::has('pages.'.$p->slug)),
            ]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCmsPages::route('/'),
            'edit' => Pages\EditCmsPage::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

<?php

namespace App\Filament\Resources\AuthorResource\RelationManagers;

use App\Filament\Resources\TitleResource;
use App\Filament\Resources\TitleResource\RelationManagers\TranslatorsRelationManager;
use App\Models\Title;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Œuvres traduites ou révisées : consultation seule, les traducteurs se choisissent depuis la fiche de l'œuvre */
class TranslationsRelationManager extends RelationManager
{
    protected static string $relationship = 'translations';
    protected static ?string $title = 'Traductions';
    protected static ?string $modelLabel = 'traduction';
    protected static ?string $pluralModelLabel = 'traductions';

    public function table(Table $table): Table
    {
        return $table
            ->allowDuplicates()
            ->description('Les traducteurs se choisissent depuis la fiche de l\'oeuvre, onglet « Traducteurs ».')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Oeuvre')
                    ->searchable(['titles.name'])
                    ->sortable(['titles.name']),
                Tables\Columns\TextColumn::make('role')
                    ->label('Rôle')
                    ->state(fn (Title $record) => TranslatorsRelationManager::roles()[(int) $record->stage] ?? "Étape {$record->stage}"),
                Tables\Columns\TextColumn::make('title_authors')
                    ->label('Auteurs')
                    // Avec allowDuplicates, l'id de la ligne est celui de la liaison : l'oeuvre se relit par title_id
                    ->state(fn (Title $record) => Title::find($record->title_id)?->authors->pluck('fullName')->implode(' ; ')),
                Tables\Columns\TextColumn::make('copyright')
                    ->sortable(['titles.copyright']),
                Tables\Columns\TextColumn::make('translators')
                    ->label('Libellé')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('titles.copyright')
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('Voir l\'oeuvre')
                    ->icon('heroicon-m-eye')
                    ->url(fn (Title $record) => TitleResource::getUrl('view', ['record' => $record->title_id])),
            ])
            ->emptyStateHeading('Aucune traduction')
            ->emptyStateDescription('Aucune oeuvre traduite ou révisée n\'est rattachée à cette fiche.');
    }
}

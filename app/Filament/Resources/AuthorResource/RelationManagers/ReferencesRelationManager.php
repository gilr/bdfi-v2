<?php

namespace App\Filament\Resources\AuthorResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Actions\AttachAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\AuthorResource;

class ReferencesRelationManager extends RelationManager
{
    protected static string $relationship = 'references';
    protected static ?string $title = 'Dénomination référence de l\'auteur';
    protected static ?string $modelLabel = 'dénomination de référence';
    protected static ?string $pluralModelLabel = 'dénominations de référence';

    public function form(Form $form): Form
    {
        // Consultation de la fiche liée : re-utilisation de la form de l'auteur
        return AuthorResource::form($form);
    }

    public function table(Table $table): Table
    {
        return $table
            // Nom et prénom dans les listes de choix (homonymes sur le nom seul)
            ->recordTitle(fn ($record): string => trim("{$record->name} {$record->first_name}"))
            ->columns([
                Tables\Columns\TextColumn::make('fullName')
                    ->label('Nom complet'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('first_name')
                    ->label('Prénom')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('legal_name')
                    ->label('Nom légal')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('alt_names')
                    ->label('Autres formes')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_pseudonym')
                    ->label('Pseu')
                    ->boolean(),
                Tables\Columns\TextColumn::make('gender')
                    ->label('H/F')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('birth_date')
                    ->label('Né le')
                    ->sortable()
                    ->searchable(),
            ])
            ->inverseRelationship('signatures')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'first_name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->helperText('Recherche par le nom OU le prénom'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucune dénomination de référence')
            ->emptyStateDescription('Aucune dénomination de référence n\'est associée à cette fiche.')
            ->emptyStateActions([
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'first_name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->helperText('Recherche par le nom OU le prénom'),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

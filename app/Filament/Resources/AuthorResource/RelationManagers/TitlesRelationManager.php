<?php

namespace App\Filament\Resources\AuthorResource\RelationManagers;

use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\TitleResource;
use App\Models\Title;
use App\Bdfi\AuthorCounters;

class TitlesRelationManager extends RelationManager
{
    protected static string $relationship = 'titles';
    protected static ?string $title = 'Oeuvres';
    protected static ?string $modelLabel = 'oeuvre';
    protected static ?string $pluralModelLabel = 'oeuvres';

    public function form(Form $form): Form
    {
        // Consultation de la fiche liée : re-utilisation de la form de l'oeuvre
        return TitleResource::form($form);
    }

    public function table(Table $table): Table
    {
        return $table
            // Nom, type, copyright et titre original dans les listes de choix (le nom seul n'est pas discriminant),
            // comme pour l'attachement depuis une publication
            ->recordTitle(fn (Title $record): string => "{$record->name} - {$record->type->getLabel()} ({$record->copyright} {$record->title_vo})")
            ->columns([
                Tables\Columns\TextColumn::make('name'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            // Ni création ni modification depuis l'auteur : l'oeuvre se crée et se modifie depuis sa propre fiche
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->after(fn () => AuthorCounters::refresh([$this->getOwnerRecord()->getKey()]))
                    ->recordSelectSearchColumns(['name', 'title_vo']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DetachAction::make()
                    ->after(fn () => AuthorCounters::refresh([$this->getOwnerRecord()->getKey()])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make()
                        ->after(fn () => AuthorCounters::refresh([$this->getOwnerRecord()->getKey()])),
                ]),
            ])
            ->emptyStateHeading('Aucune oeuvre')
            ->emptyStateDescription('Aucune oeuvre n\'est rattachée à cet auteur.')
            ->emptyStateActions([
                Tables\Actions\AttachAction::make()
                    ->after(fn () => AuthorCounters::refresh([$this->getOwnerRecord()->getKey()]))
                    ->recordSelectSearchColumns(['name', 'title_vo']),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

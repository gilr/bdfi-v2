<?php

namespace App\Filament\Resources\TitleResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\AuthorResource;
use App\Models\Author;
use App\Bdfi\AuthorCounters;

class AuthorsRelationManager extends RelationManager
{
    protected static string $relationship = 'authors';
    protected static ?string $title = 'Auteurs';
    protected static ?string $modelLabel = 'auteur';
    protected static ?string $pluralModelLabel = 'auteurs';


    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        return AuthorResource::form($form);
    }

    public function table(Table $table): Table
    {
        return $table
            // Nom et prénom dans les listes de choix (homonymes sur le nom seul)
            ->recordTitle(fn (Author $record): string => trim("{$record->name} {$record->first_name}"))
            ->columns([
                Tables\Columns\TextColumn::make('fullName')
                    ->label('Nom'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
//                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->after(fn () => AuthorCounters::refreshTitle($this->getOwnerRecord()->getKey()))
                    ->recordSelectSearchColumns(['name', 'first_name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->helperText('Recherche par le nom OU le prénom'),
                ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
//                Tables\Actions\EditAction::make(),
                Tables\Actions\DetachAction::make()
                    ->after(fn (Author $record) => AuthorCounters::refresh([$record->id])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make()
                        ->after(fn ($records) => AuthorCounters::refresh($records->pluck('id'))),
                ]),
            ])
            ->emptyStateHeading('Aucun auteur')
            ->emptyStateDescription('Aucun auteur n\'est rattaché à cette oeuvre.')
            ->emptyStateActions([
                Tables\Actions\AttachAction::make()
                    ->after(fn () => AuthorCounters::refreshTitle($this->getOwnerRecord()->getKey()))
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

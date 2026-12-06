<?php

namespace App\Filament\Resources\PublisherResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CollectionResource;
use App\Enums\CollectionType;
use App\Enums\CollectionSupport;
use App\Enums\CollectionFormat;
use App\Enums\CollectionGenre;
use App\Enums\CollectionCible;

class CollectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'collections';
    protected static ?string $title = 'Collections de l\'éditeur';
    protected static ?string $modelLabel = 'collection';
    protected static ?string $pluralModelLabel = 'collections';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        $form = CollectionResource::form($form);

        // À la création depuis la fiche d'un éditeur : cet éditeur est celui de la collection (non modifiable),
        // les éditeurs 2 et 3 s'ajoutent ensuite depuis la fiche de la collection
        if ($form->getOperation() === 'create') {
            foreach ($form->getFlatComponents(withHidden: true) as $component) {
                if (! $component instanceof Forms\Components\Field) {
                    continue;
                }
                match ($component->getName()) {
                    'publisher_id' => $component->default($this->getOwnerRecord()->getKey())->disabled(),
                    'publisher2_id', 'publisher3_id' => $component->disabled(),
                    default => null,
                };
            }
        }

        return $form;
    }

    public function table(Table $table): Table
    {
        return CollectionResource::table($table)
            ->recordTitleAttribute('name')
            ->inverseRelationship('publisher')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            // Création seulement : associer ou dissocier une collection existante (qui a jusqu'à trois éditeurs)
            // se fait depuis la fiche de la collection
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
//                Tables\Actions\DeleteAction::make(),
//                Tables\Actions\ForceDeleteAction::make(),
//                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DeleteBulkAction::make(),
//                    Tables\Actions\RestoreBulkAction::make(),
//                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucune collection')
            ->emptyStateDescription('Cet éditeur n\'a encore aucune collection.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Il est possible de créer une nouvelle collection de cet éditeur, mais pas d\'associer une collection pré-existante, ni dissocier une collection liée. Dans les rares cas de besoin, passer par la fiche collection pour modifier les éditeurs attachés.');
    }
}

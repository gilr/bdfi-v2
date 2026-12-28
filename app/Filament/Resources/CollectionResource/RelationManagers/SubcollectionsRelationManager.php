<?php

namespace App\Filament\Resources\CollectionResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CollectionResource;

class SubcollectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subcollections';
    protected static ?string $title = 'Sous-collections';
    protected static ?string $modelLabel = 'sous-collection';
    protected static ?string $pluralModelLabel = 'sous-collections';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        $form = CollectionResource::form($form);

        // À la création depuis la fiche d'une collection : la sous-collection a pour parent cette collection
        // (non modifiable) et reprend ses éditeurs (modifiables)
        if ($form->getOperation() === 'create') {
            $owner = $this->getOwnerRecord();
            foreach ($form->getFlatComponents(withHidden: true) as $component) {
                if (! $component instanceof Forms\Components\Select) {
                    continue;
                }
                match ($component->getName()) {
                    'parent_id'     => $component->default($owner->getKey())->disabled(),
                    'publisher_id'  => $component->default($owner->publisher_id),
                    'publisher2_id' => $component->default($owner->publisher2_id),
                    'publisher3_id' => $component->default($owner->publisher3_id),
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
            ->inverseRelationship('parent')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            // Création seulement : associer ou dissocier une collection existante est dangereux (elle peut déjà
            // avoir un parent) et se ferait, si besoin, depuis la fiche de la sous-collection
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => $this->getOwnerRecord()->parent_id === null),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
//                Tables\Actions\EditAction::make(),
//                Tables\Actions\DeleteAction::make(),
//                Tables\Actions\ForceDeleteAction::make(),
//                Tables\Actions\RestoreAction::make(),
            ])
            ->emptyStateHeading('Aucune sous-collection')
            ->emptyStateDescription(fn (): string => $this->getOwnerRecord()->parent_id === null
                ? 'Cette collection n\'a pas de sous-collection.'
                : 'Cette collection a un parent : elle ne peut pas avoir de sous-collections (deux niveaux au plus).')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => $this->getOwnerRecord()->parent_id === null),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Liste des sous-collections de niveau immédiatement inférieur.');
    }
}

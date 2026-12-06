<?php

namespace App\Filament\Resources\CycleResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CycleResource;

class SubseriesRelationManager extends RelationManager
{
    protected static string $relationship = 'subseries';
    protected static ?string $title = 'Sous-séries';
    protected static ?string $modelLabel = 'sous-série';
    protected static ?string $pluralModelLabel = 'sous-séries';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        $form = CycleResource::form($form);

        // À la création depuis la fiche d'un cycle : ce cycle est le parent de la sous-série (non modifiable)
        if ($form->getOperation() === 'create') {
            foreach ($form->getFlatComponents(withHidden: true) as $component) {
                if ($component instanceof Forms\Components\Select && $component->getName() === 'parent_id') {
                    $component->default($this->getOwnerRecord()->getKey())->disabled();
                }
            }
        }

        return $form;
    }

    public function table(Table $table): Table
    {
        return CycleResource::table($table)
            ->recordTitleAttribute('name')
            ->inverseRelationship('parent')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            // Création seulement : une sous-série a toujours un parent, donc l'associer ou la dissocier
            // se fait, si besoin, depuis la fiche de la sous-série concernée
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
//                Tables\Actions\EditAction::make(),
//                Tables\Actions\DeleteAction::make(),
//                Tables\Actions\ForceDeleteAction::make(),
//                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DissociateBulkAction::make(),
//                    Tables\Actions\DeleteBulkAction::make(),
//                    Tables\Actions\RestoreBulkAction::make(),
//                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucune sous-série')
            ->emptyStateDescription('Ce cycle n\'a pas de sous-série.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

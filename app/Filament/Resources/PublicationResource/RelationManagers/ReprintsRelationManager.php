<?php

namespace App\Filament\Resources\PublicationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\ReprintResource;

class ReprintsRelationManager extends RelationManager
{
    protected static string $relationship = 'reprints';
    protected static ?string $title = 'Retirages';
    protected static ?string $modelLabel = 'retirage';
    protected static ?string $pluralModelLabel = 'retirages';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        $form = ReprintResource::form($form);

        // La publication d'origine est la publication courante : affichée (le slug en dépend), non modifiable
        $owner = $this->getOwnerRecord();
        foreach ($form->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof Forms\Components\Select && $component->getName() === 'publication_id') {
                $component->hidden(false)->default($owner->getKey())->disabled();
            }
        }

        return $form;
    }

    public function table(Table $table): Table
    {
        return ReprintResource::table($table)
            ->inverseRelationship('publication')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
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
//                    Tables\Actions\DissociateBulkAction::make(),
//                    Tables\Actions\DeleteBulkAction::make(),
//                    Tables\Actions\RestoreBulkAction::make(),
//                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun retirage')
            ->emptyStateDescription('Aucun retirage n\'est enregistré pour cette publication.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Retirages à l\'identique de la publication.');
    }
}

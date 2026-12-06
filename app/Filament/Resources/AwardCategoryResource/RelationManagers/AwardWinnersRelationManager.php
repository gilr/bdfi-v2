<?php

namespace App\Filament\Resources\AwardCategoryResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\AssociateAction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\AwardWinnerResource;

class AwardWinnersRelationManager extends RelationManager
{
    protected static string $relationship = 'award_winners';
    protected static ?string $title = 'Gagnants de cette catégorie du prix';
    protected static ?string $modelLabel = 'lauréat';
    protected static ?string $pluralModelLabel = 'lauréats';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        return AwardWinnerResource::form($form);
    }

    public function table(Table $table): Table
    {
        // Re-utilisation de la table des catégories
        return AwardWinnerResource::table($table)
            ->recordTitleAttribute('name')
            ->inverseRelationship('category')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->defaultSort('year', 'desc')
            ->headerActions([
//                Tables\Actions\AssociateAction::make()
//                    ->recordSelectSearchColumns(['name']),
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                  Tables\Actions\EditAction::make(),
//                Tables\Actions\DissociateAction::make(),
//                Tables\Actions\DeleteAction::make(),
//                Tables\Actions\ForceDeleteAction::make(),
//                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                ]),
            ])
            ->emptyStateHeading('Aucun lauréat')
            ->emptyStateDescription('Aucun lauréat n\'est encore enregistré pour cette catégorie.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
//                Tables\Actions\AssociateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

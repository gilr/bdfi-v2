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
        return ReprintResource::form($form);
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
//                Tables\Actions\AssociateAction::make(),
            ])
            ->actions([
//                Tables\Actions\ViewAction::make(),
//                Tables\Actions\EditAction::make(),
//                Tables\Actions\DissociateAction::make(),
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
//                Tables\Actions\CreateAction::make(),
                Tables\Actions\AssociateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Sont à associer ici les retirages à l\'identique de la publications.');
    }
}

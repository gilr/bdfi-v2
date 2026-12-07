<?php

namespace App\Filament\Resources\AuthorResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\WebsiteResource;

class WebsitesRelationManager extends RelationManager
{
    protected static string $relationship = 'websites';
    protected static ?string $title = 'Les sites web';
    protected static ?string $modelLabel = 'site web';
    protected static ?string $pluralModelLabel = 'sites web';

    public function form(Form $form): Form
    {
        // Re-utilisation de la form de vue/modification
        return WebsiteResource::form($form);
    }

    public function table(Table $table): Table
    {
        return WebsiteResource::table($table)
            ->recordTitleAttribute('URL')
            ->inverseRelationship('author')
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AssociateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun site web')
            ->emptyStateDescription('Aucun site web n\'est associé à cet auteur.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AssociateAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Sites web officiels personnel, du forum bdfi ou autres sites connus associés à l\'auteur');
    }
}

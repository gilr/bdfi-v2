<?php

namespace App\Filament\Resources\AuthorResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PublicationResource;
use App\Enums\AuthorPublicationRole;

class PublicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allPublications';
    protected static ?string $title = 'Publications créditées à l\'auteur';
    protected static ?string $modelLabel = 'publication';
    protected static ?string $pluralModelLabel = 'publications';

    public function form(Form $form): Form
    {
        // Modification : seul le rôle (donnée de liaison) se change ici
        if ($form->getOperation() === 'edit') {
            return $form->schema([self::roleField()]);
        }

        // Consultation de la fiche liée : re-utilisation de la form de la publication
        return PublicationResource::form($form);
    }

    private static function roleField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('role')
            ->label('Rôle')
            ->options(AuthorPublicationRole::class)
            ->default(AuthorPublicationRole::AUTHOR)
            ->required();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('role')
                    ->label('Rôle'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            // Pas de création depuis l'auteur : la publication se crée depuis sa propre fiche
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        self::roleField(),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Modifier rôle'),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                ]),
            ])
            ->emptyStateHeading('Aucune publication')
            ->emptyStateDescription('Aucune publication n\'est rattachée directement à cet auteur.')
            ->emptyStateActions([
                Tables\Actions\AttachAction::make()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        self::roleField(),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

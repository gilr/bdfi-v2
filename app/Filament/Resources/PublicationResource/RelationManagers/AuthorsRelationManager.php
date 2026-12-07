<?php

namespace App\Filament\Resources\PublicationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\AuthorResource;
use App\Enums\AuthorPublicationRole;
use App\Models\Author;

class AuthorsRelationManager extends RelationManager
{
    protected static string $relationship = 'authors';
    protected static ?string $title = 'Auteurs à créditer au niveau de la publication';
    protected static ?string $modelLabel = 'auteur';
    protected static ?string $pluralModelLabel = 'auteurs';


    // Pastille de l'onglet : nombre d'auteurs, en orange s'il n'y en a aucun (possible pour une anthologie ou une
    // revue, mais c'est aussi ce qui manque à une publication dupliquée)
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->authors()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->authors()->exists() ? 'gray' : 'warning';
    }

    public static function getBadgeTooltip(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->authors()->exists() ? null : 'Aucun auteur (normal pour une anthologie ou une revue, sinon à renseigner).';
    }

    public function form(Form $form): Form
    {
        // Fiche de l'auteur (consultation, création, modification), complétée du rôle dans la publication
        // (donnée de liaison) en création et en consultation. Le changement de rôle seul a son propre formulaire.
        $form = AuthorResource::form($form);

        if ($form->getOperation() === 'edit') {
            return $form;
        }

        return $form->schema([
            Forms\Components\Section::make('Rôle dans la publication')
                ->schema([
                    self::roleField()
                        ->afterStateHydrated(fn ($component, $record) => $record?->pivot ? $component->state($record->pivot->role) : null),
                ]),
            ...$form->getComponents(withHidden: true),
        ]);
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
            ->recordTitle(fn (Author $record): string => "{$record->name} {$record->first_name}")
            ->columns([
                Tables\Columns\TextColumn::make('fullName')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('role')
           ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'first_name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->helperText('Recherche par le nom OU le prénom'),
                        self::roleField(),
                ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                // Modification de la fiche de l'auteur
                Tables\Actions\EditAction::make(),
                // Modification de la donnée de liaison seule
                Tables\Actions\EditAction::make('changeRole')
                    ->label('Changer rôle')
                    ->icon('heroicon-m-user-circle')
                    ->form([self::roleField()])
                    ->mountUsing(fn (Forms\Form $form, Author $record) => $form->fill(['role' => $record->pivot->role])),
                Tables\Actions\DetachAction::make(),
//                Tables\Actions\DeleteAction::make(),
//                Tables\Actions\ForceDeleteAction::make(),
//                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DetachBulkAction::make(),
//                    Tables\Actions\DeleteBulkAction::make(),
//                    Tables\Actions\RestoreBulkAction::make(),
//                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun auteur')
            ->emptyStateDescription('Aucun auteur n\'est crédité au niveau de la publication.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'first_name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->helperText('Recherche par le nom OU le prénom'),
                        self::roleField(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

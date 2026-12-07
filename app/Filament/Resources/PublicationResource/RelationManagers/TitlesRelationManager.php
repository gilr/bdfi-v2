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
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\TitleResource;
use App\Models\Title;

class TitlesRelationManager extends RelationManager
{
    protected static string $relationship = 'titles';
    protected static ?string $title = 'Oeuvres (recueil, texte, paratexte...) du sommaire';
    protected static ?string $modelLabel = 'oeuvre';
    protected static ?string $pluralModelLabel = 'oeuvres';


    // Pastille de l'onglet : nombre de textes, en rouge s'il n'y en a aucun (le contenu principal est indispensable ;
    // une publication dupliquée n'a pas encore ses liens)
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->titles()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->titles()->exists() ? 'gray' : 'danger';
    }

    public static function getBadgeTooltip(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->titles()->exists() ? null : 'Aucun contenu : le contenu principal est indispensable.';
    }

    /**
     * La relation Publication->titles est triée sur des colonnes de la table du sommaire (order, id). Pour l'action
     * "attacher", Filament recopie ces colonnes dans le SELECT sans les renommer : table_of_content.id remplaçait
     * alors l'id du texte (liste en double, et rattachement du mauvais texte, ou clé étrangère invalide). Le tri
     * de l'onglet est assuré par defaultSort('order') : on retire donc celui de la relation ici.
     */
    public function getRelationship(): Relation | Builder
    {
        return parent::getRelationship()->reorder();
    }

    public function form(Form $form): Form
    {
        if ($form->getOperation() === 'edit')
        {
            return $form
                ->schema([
                Forms\Components\TextInput::make('order')->default(1)
                    ->label ('ordre de l\'élément dans l\'ouvrage.')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('start_page')
                    ->label ('Numéro de première page du titre ou début du texte.')
                    ->helperText('Indiquer le numéro de page du titre s\'il est une ou plusieurs pages avant le début de texte.')
                    ->maxLength(8),
                Forms\Components\TextInput::make('end_page')
                    ->label ('Numéro de dernière page du texte.')
                    ->maxLength(8),
                Forms\Components\TextInput::make('level')
                    ->label ('"Niveau" de l\'élément')
                    ->helperText('"0.0" pour l\'équivalent à la publication elle même. "1.0" pour un texte, collection ou section de premier niveau. "2.0" pour un élément de second niveau, etc...')
                    ->numeric()
                    ->default(0)
                    ->required(),
                ]);
        }
        else
        {
            // Re-utilisation de la form de vue/création, complétée des données de position dans le sommaire (table
            // pivot) : enregistrées avec le lien à la création, lues sur le pivot en consultation.
            $form = TitleResource::form($form);

            return $form->schema([
                Forms\Components\Section::make('Position dans le sommaire')
                    ->schema(array_map(
                        fn ($field) => $field->afterStateHydrated(function ($component, $record) {
                            if ($record?->pivot) {
                                $component->state($record->pivot->{$component->getName()});
                            }
                        }),
                        [
                            Forms\Components\TextInput::make('order')->default(1)
                                ->label('Ordre de l\'élément dans l\'ouvrage')
                                ->helperText('L\'ordre commence à 1')
                                ->numeric()
                                ->required(),
                            Forms\Components\TextInput::make('level')
                                ->label('"Niveau" de l\'élément')
                                ->helperText('"0.0" pour l\'équivalent à la publication elle même. "1.0" pour un texte, collection ou section de premier niveau. "2.0" pour un élément de second niveau, etc...')
                                ->numeric()
                                ->default(0)
                                ->required(),
                            Forms\Components\TextInput::make('start_page')
                                ->label('Numéro de première page du titre ou début du texte')
                                ->maxLength(8),
                            Forms\Components\TextInput::make('end_page')
                                ->label('Numéro de dernière page du texte')
                                ->maxLength(8),
                        ]
                    ))
                    ->columns(2),
                ...$form->getComponents(withHidden: true),
            ]);
        }
  }

    public function table(Table $table): Table
    {
        return $table
//            ->recordTitleAttribute('name')
            ->recordTitle(fn (Title $record): string => "{$record->name} - {$record->type->getLabel()} ({$record->copyright} {$record->title_vo})")
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type de contenu'),
                Tables\Columns\TextColumn::make('level')
                    ->label('Niveau'),
                Tables\Columns\TextColumn::make('order')
                    ->label('Ordre'),
                Tables\Columns\TextColumn::make('start_page')
                    ->label('Page début'),
                Tables\Columns\TextColumn::make('end_page')
                    ->label('Page fin'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'title_vo'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('order')->default(1)
                            ->label ('ordre de l\'élément dans l\'ouvrage.')
                            ->helperText('L\'ordre commence à 1')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('start_page')
                            ->label ('Numéro de première page du titre ou début du texte.')
                            ->helperText('Indiquer le numéro de page du titre s\'il est une ou plusieurs pages avant le début de texte')
                            ->maxLength(8),
                        Forms\Components\TextInput::make('end_page')
                            ->label ('Numéro de dernière page du texte')
                            ->maxLength(8),
                        Forms\Components\TextInput::make('level')
                            ->label ('"Niveau" de l\'élément')
                            ->helperText('"0.0" pour l\'équivalent à la publication elle même. "1.0" pour un texte, collection ou section de premier niveau. "2.0" pour un élément de second niveau, etc...')
                            ->numeric()
                            ->default(0)
                            ->required(),
                ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Changer positions'),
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
            ->emptyStateHeading('Aucun contenu')
            ->emptyStateDescription('Le sommaire est vide : ajoutez au moins le contenu principal (niveau 0), indispensable.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'title_vo'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('order')->default(1)
                            ->label ('ordre de l\'élément dans l\'ouvrage.')
                            ->helperText('L\'ordre commence à 1')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('start_page')
                            ->label ('Numéro de première page du titre ou début du texte.')
                            ->helperText('Indiquer le numéro de page du titre s\'il est une ou plusieurs pages avant le début de texte')
                            ->maxLength(8),
                        Forms\Components\TextInput::make('end_page')
                            ->label ('Numéro de dernière page du texte')
                            ->maxLength(8),
                        Forms\Components\TextInput::make('level')
                            ->label ('"Niveau" de l\'élément')
                            ->helperText('"0.0" pour l\'équivalent à la publication elle même. "1.0" pour un texte, collection ou section de premier niveau. "2.0" pour un élément de second niveau, etc...')
                            ->numeric()
                            ->default(0)
                            ->required(),
                ])
            ])
            ->defaultSort('order', 'asc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Le niveau 0 est réservé au contenu principal, nom de la compulation (recueil ou omnibus) ou du roman, ou des contenus principaux si par exemple le roman est accpompagné de quelques paratextes. Le niveau 1 pour les contenus des compilations, et le 2 pour le contenu d\'une compilation incluse dans une compilation. Les 0.5 ou 1.5 pour des noms de "sections" (regroupement de texts). L\'ordre sert à ordonner l\'affichage.');
    }
}

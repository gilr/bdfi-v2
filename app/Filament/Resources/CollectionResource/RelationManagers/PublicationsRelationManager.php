<?php

namespace App\Filament\Resources\CollectionResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\Section;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PublicationResource;
use App\Enums\PublicationContent;
use App\Enums\PublicationSupport;
use App\Enums\PublicationFormat;
use App\Enums\GenreAppartenance;
use App\Enums\GenreStat;
use App\Enums\AudienceTarget;

class PublicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allPublications';
    protected static ?string $title = 'Publications de la collection';
    protected static ?string $modelLabel = 'publication';
    protected static ?string $pluralModelLabel = 'publications';

    public function form(Form $form): Form
    {
        // Modification : seules les données de liaison (ordre et numéro dans la collection) se changent ici,
        // la publication elle-même se modifie depuis sa fiche
        if ($form->getOperation() === 'edit') {
            return $form->schema(self::pivotFields())->columns(2);
        }

        return $form
            ->schema([
                Section::make('Position de l\'ouvrage dans la collection')
                    ->schema(array_map(
                        fn ($field) => $field->afterStateHydrated(function ($component, $record) {
                            // En consultation, valeurs lues dans la table de liaison
                            if ($record?->pivot) {
                                $component->state($record->pivot->{$component->getName()});
                            }
                        }),
                        self::pivotFields()
                    ))
                    ->columns(2),
                Forms\Components\TextInput::make('name')
                    ->label('Titre de la publication')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('publisher_id')
                    ->label('Editeur')
                    ->relationship('publisher', 'name')
                    ->searchable(['name']),
                Forms\Components\Select::make('type')
                    ->label('Type de contenu')
                    ->options(PublicationContent::class),
                Forms\Components\Select::make('support')
                    ->label('Type de support')
                    ->options(PublicationSupport::class)
                    ->default(PublicationSupport::PAPIER),
                Forms\Components\Toggle::make('is_visible')
                    ->label('Visible sur le site')
                    ->default(True),
                Forms\Components\Select::make('is_genre')
                    ->label('Appartenance au genres référencés')
                    ->options(GenreAppartenance::class),
                Forms\Components\TextInput::make('isbn')
                    ->maxLength(18),
                Forms\Components\TextInput::make('approximate_parution')
                    ->label('Date de parution')
                    ->maxLength(10),
                Forms\Components\TextInput::make('ai')
                    ->label('AI (Achevé d\'imprimé)')
                    ->Length(10),
                Forms\Components\TextInput::make('dl')
                    ->label('DL(Dépot légal)')
                    ->Length(10),
                ])
                  ->columns(2);
}

    /** Données de liaison avec la collection : ordre (obligatoire, 1 par défaut) et numéro (facultatif) */
    private static function pivotFields(): array
    {
        return [
            Forms\Components\TextInput::make('order')
                ->label('Ordre')
                ->helperText('Ordre de l\'ouvrage dans la collection')
                ->numeric()
                ->default(1)
                ->required()
                ->afterStateHydrated(fn ($component, $record) => $record?->pivot ? $component->state($record->pivot->order) : null),
            // Valeur lue sur le lien : la publication a aussi son propre champ "number" (numéro chez l'éditeur)
            Forms\Components\TextInput::make('number')
                ->label('Numéro')
                ->helperText('Numéro dans la collection - Ne renseigner que s\'il existe')
                ->maxLength(16)
                ->afterStateHydrated(fn ($component, $record) => $record?->pivot ? $component->state($record->pivot->number) : null),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                // Numéro dans la collection (lien), pas le numéro de la publication chez son éditeur
                Tables\Columns\TextColumn::make('number')
                    ->label('n°')
                    ->getStateUsing(fn ($record) => $record->pivot?->number),
                Tables\Columns\TextColumn::make('order')
                    ->label('ordre'),
                Tables\Columns\TextColumn::make('approximate_parution')
                    ->label('Parution')
                    ->searchable(),
                Tables\Columns\TextColumn::make('dl')
                    ->label('DL')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ai')
                    ->label('AI')
                    ->searchable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour le')
                    ->dateTime('j M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('editor.name')
                    ->label('par')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
//                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...self::pivotFields(),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Modifier numéros'),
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
            ->emptyStateHeading('Aucune publication')
            ->emptyStateDescription('Aucune publication n\'est encore rattachée à cette collection.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...self::pivotFields(),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }
}

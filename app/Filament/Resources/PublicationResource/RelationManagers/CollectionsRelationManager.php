<?php

namespace App\Filament\Resources\PublicationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CollectionResource;
use App\Models\Collection;

class CollectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'collections';
    protected static ?string $title = 'Collections de la publication';
    protected static ?string $modelLabel = 'collection';
    protected static ?string $pluralModelLabel = 'collections';

    public function form(Form $form): Form
    {
        if ($form->getOperation() === 'edit')
        {
            return $form
                ->schema([
                Forms\Components\TextInput::make('order')->default(1)
                    ->label ('ordre')
                    ->helperText ('Ordre de l\'ouvrage dans la collection')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('number')
                    ->label ('Numéro')
                    ->helperText('Numéro dans la collection - Ne renseigner que si existe et est renseigné')
                    ->maxLength(16),
                ]);
        }
        else
        {
            // Re-utilisation de la form de vue/création, complétée des données de rattachement (table pivot) :
            // à la création, elles sont enregistrées avec le lien ; en consultation, elles sont lues sur le pivot.
            $form = CollectionResource::form($form);

            return $form->schema([
                Forms\Components\Section::make('Position de l\'ouvrage dans la collection')
                    ->schema([
                        Forms\Components\TextInput::make('order')->default(1)
                            ->label('Ordre')
                            ->helperText('Ordre de l\'ouvrage dans la collection')
                            ->numeric()
                            ->required()
                            ->afterStateHydrated(fn ($component, $record) => $record?->pivot ? $component->state($record->pivot->order) : null),
                        Forms\Components\TextInput::make('number')
                            ->label('Numéro')
                            ->helperText('Numéro dans la collection - Ne renseigner que s\'il existe')
                            ->maxLength(16)
                            ->afterStateHydrated(fn ($component, $record) => $record?->pivot ? $component->state($record->pivot->number) : null),
                    ])
                    ->columns(2),
                ...$form->getComponents(withHidden: true),
            ]);
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type de contenu'),
                Tables\Columns\TextColumn::make('number')
                    ->label('Numéro'),
                Tables\Columns\TextColumn::make('order')
                    ->label('Ordre'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name'])
                    ->recordTitle(fn (Collection $record): string => $record->fullName)
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('order')->default(1)
                            ->label ('ordre')
                            ->helperText ('Ordre de l\'ouvrage dans la collection')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('number')
                            ->label ('Numéro')
                            ->helperText('Numéro dans la collection - Ne renseigner que si existe et est renseigné')
                            ->maxLength(16),
                ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Changer numéros'),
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
            ->emptyStateHeading('Aucune collection')
            ->emptyStateDescription('Cette publication n\'est rattachée à aucune collection (publication hors collection).')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name'])
                    ->recordTitle(fn (Collection $record): string => $record->fullName)
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('order')->default(1)
                            ->label ('ordre')
                            ->helperText ('Ordre de l\'ouvrage dans la collection')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('number')
                            ->label ('Numéro')
                            ->helperText('Numéro dans la collection - Ne renseigner que si existe et est renseigné')
                            ->maxLength(16),
                ])
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Le numéro est le numéro dans la collection (si renseigné et visible sur la publication). L\'ordre sert à ordonner les publications dans la page collection.');
    }
}

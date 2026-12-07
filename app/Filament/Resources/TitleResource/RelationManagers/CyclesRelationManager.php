<?php

namespace App\Filament\Resources\TitleResource\RelationManagers;

use App\Filament\Resources\CycleResource;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Actions\AttachAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CyclesRelationManager extends RelationManager
{
    protected static string $relationship = 'cycles';
    protected static ?string $title = 'Cycles et séries de l\'oeuvre';
    protected static ?string $modelLabel = 'cycle';
    protected static ?string $pluralModelLabel = 'cycles';

    /** Champs de la liaison (table cycle_title) : repris par le formulaire et par AttachAction */
    private static function pivotFields(): array
    {
        return [
            Forms\Components\TextInput::make('number')
                ->label('Numéro dans le cycle')
                ->maxLength(16),
            Forms\Components\TextInput::make('order')
                ->label('Ordre')
                ->numeric()
                ->default(0),
        ];
    }

    public function form(Form $form): Form
    {
        // Création, consultation et modification partagent le même formulaire : les sections du cycle
        // (CycleResource) plus une section "Rattachement" pour les données de la liaison (cycle_title).
        // Filament remplit/enregistre tout seul les champs du bon côté (cycle ou pivot) selon leur nom ;
        // "Voir" reste lecture seule automatiquement (comportement Filament standard en mode "view").
        // Modification : seule la liaison se change ici, le cycle se modifie depuis sa propre fiche
        if ($form->getOperation() === 'edit') {
            return $form->schema([
                Section::make('Rattachement')
                    ->schema(array_map(
                        fn ($field) => $field->afterStateHydrated(function ($component, $record) {
                            if ($record?->pivot) {
                                $component->state($record->pivot->{$component->getName()});
                            }
                        }),
                        static::pivotFields()
                    ))
                    ->columns(2),
            ]);
        }

        return $form
            ->schema([
                ...CycleResource::formSections(),
                Section::make('Rattachement')
                    ->schema(static::pivotFields())
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('number')
                    ->label('Numéro dans le cycle'),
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
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...static::pivotFields(),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Modifier la liaison'),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun cycle')
            ->emptyStateDescription('Cette oeuvre ne fait partie d\'aucun cycle ou série.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...static::pivotFields(),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Le numéro dans le cycle est celui de la numérotation officielle originale. L\'ordre sert à ordonner l\'affichage. Il peut être particulièrement utile pour des nouvelles non numérotées mais qui s\'insèrent à des moments particuliers de la série.');
    }
}

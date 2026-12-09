<?php

namespace App\Filament\Resources\CycleResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Actions\AttachAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\TitleResource;
use App\Models\Title;

class TitlesRelationManager extends RelationManager
{
    protected static string $relationship = 'titles';
    protected static ?string $title = 'Oeuvres du cycle';
    protected static ?string $modelLabel = 'oeuvre';
    protected static ?string $pluralModelLabel = 'oeuvres';

    public function form(Form $form): Form
    {
        // Modification : seules les données de liaison (numéro et ordre dans le cycle) se changent ici,
        // l'oeuvre elle-même se modifie depuis sa fiche
        if ($form->getOperation() === 'edit') {
            return $form->schema(self::pivotFields())->columns(2);
        }

        // Consultation de la fiche liée : re-utilisation de la form de l'oeuvre
        return TitleResource::form($form);
    }

    /** Données de liaison avec le cycle (table cycle_title) : numéro (facultatif) et ordre (0 par défaut) */
    private static function pivotFields(): array
    {
        return [
            Forms\Components\TextInput::make('number')
                ->label('Numéro')
                ->helperText('Numéro dans le cycle (numérotation officielle originale) - Ne renseigner que s\'il existe')
                ->maxLength(16),
            Forms\Components\TextInput::make('order')
                ->label('Ordre')
                ->helperText('Ordre de l\'oeuvre dans le cycle (sert à ordonner l\'affichage)')
                ->numeric()
                ->default(0)
                ->required(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Title $record): string => "{$record->name} - {$record->type->getLabel()} ({$record->copyright} {$record->title_vo})")
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type de contenu'),
                Tables\Columns\TextColumn::make('number')
                    ->label('n°'),
                Tables\Columns\TextColumn::make('order')
                    ->label('ordre'),
                Tables\Columns\TextColumn::make('copyright')
                    ->label('Copyright'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour le')
                    ->dateTime('j M Y'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'title_vo'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...self::pivotFields(),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Modifier numéros'),
                Tables\Actions\DetachAction::make(),
            ])
            ->emptyStateHeading('Aucune oeuvre')
            ->emptyStateDescription('Aucune oeuvre n\'est rattachée à ce cycle.')
            ->emptyStateActions([
                Tables\Actions\AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'title_vo'])
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...self::pivotFields(),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description('Le numéro est celui de la numérotation officielle du cycle (si elle existe). L\'ordre sert à ordonner les oeuvres dans la page du cycle.');
    }
}

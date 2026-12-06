<?php

namespace App\Filament\Resources\TitleResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PublicationResource;
use App\Models\Publication;

class PublicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'publications';
    protected static ?string $title = 'Publications contenant cette oeuvre';
    protected static ?string $modelLabel = 'publication';
    protected static ?string $pluralModelLabel = 'publications';


    public function form(Form $form): Form
    {
        // Création, consultation et modification partagent le même formulaire : les onglets de la publication
        // (PublicationResource) plus un onglet "Rattachement" pour les données de la liaison (table_of_content).
        // Filament remplit/enregistre tout seul les champs du bon côté (publication ou pivot) selon leur nom ;
        // "Voir" reste lecture seule automatiquement (comportement Filament standard en mode "view").
        return $form
            ->schema([
                Tabs::make('Label')
                    ->tabs([
                        ...PublicationResource::formTabs(),
                        Tabs\Tab::make('Rattachement')
                            ->schema([
                                Forms\Components\TextInput::make('order')->default(1)
                                    ->label('Ordre de l\'élément dans l\'ouvrage')
                                    ->helperText('L\'ordre commence à 1')
                                    ->numeric()
                                    ->required(),
                                Forms\Components\TextInput::make('start_page')
                                    ->label('Numéro de première page du titre ou début du texte')
                                    ->helperText('Indiquer le numéro de page du titre s\'il est une ou plusieurs pages avant le début de texte.')
                                    ->maxLength(8),
                                Forms\Components\TextInput::make('end_page')
                                    ->label('Numéro de dernière page du texte')
                                    ->maxLength(8),
                                Forms\Components\TextInput::make('level')
                                    ->label('"Niveau" de l\'élément')
                                    ->helperText('"0.0" pour l\'équivalent à la publication elle même. "1.0" pour un texte, collection ou section de premier niveau. "2.0" pour un élément de second niveau, etc...')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
//            ->recordTitleAttribute('name')
            ->recordTitle(fn (Publication $record): string => "{$record->name} - {$record->type->getLabel()} ("
                . ($record->publisher->name ?? 'éditeur non renseigné') . " {$record->approximate_parution})")
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('approximate_parution')
                    ->label('Parution'),
                Tables\Columns\TextColumn::make('publisher.name')
                    ->label('Editeur'),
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
                    ->recordSelectSearchColumns(['name'])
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
                Tables\Actions\EditAction::make(),
                Tables\Actions\DetachAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucune publication')
            ->emptyStateDescription('Cette oeuvre n\'apparaît dans aucune publication.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\AttachAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->description ('Les sous-séries de niveau immédiatement inférieur.');
    }
}

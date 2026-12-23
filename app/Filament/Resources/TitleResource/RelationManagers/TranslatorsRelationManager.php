<?php

namespace App\Filament\Resources\TitleResource\RelationManagers;

use App\Bdfi\Translators\TranslatorEditor;
use App\Filament\Resources\AuthorResource;
use App\Models\Author;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Traducteurs et réviseurs de l'œuvre. Une seule action les modifie tous, avec leur ordre : le libellé
 * affiché sur le site est réécrit d'après ces choix (TranslatorEditor).
 */
class TranslatorsRelationManager extends RelationManager
{
    protected static string $relationship = 'translatorAuthors';
    protected static ?string $title = 'Traducteurs';
    protected static ?string $modelLabel = 'traducteur';
    protected static ?string $pluralModelLabel = 'traducteurs';

    /** @return array<int, string> étape => rôle */
    public static function roles(): array
    {
        return [1 => 'Traduction', 2 => 'Révision', 3 => '2e révision', 4 => '3e révision', 5 => '4e révision'];
    }

    public function table(Table $table): Table
    {
        return $table
            // Une même personne peut traduire puis réviser
            ->allowDuplicates()
            ->description(fn () => 'Libellé : ' . ($this->getOwnerRecord()->refresh()->translators ?: '(vide)'))
            ->columns([
                Tables\Columns\TextColumn::make('fullName')
                    ->label('Nom'),
                Tables\Columns\TextColumn::make('role')
                    ->label('Rôle')
                    ->state(fn (Author $record) => self::roles()[(int) $record->stage] ?? "Étape {$record->stage}"),
            ])
            ->paginated(false)
            ->headerActions([$this->editAction()])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('Voir la fiche')
                    ->icon('heroicon-m-eye')
                    ->url(fn (Author $record) => AuthorResource::getUrl('view', ['record' => $record->author_id])),
            ])
            ->emptyStateHeading('Aucun traducteur')
            ->emptyStateDescription('Aucune fiche n\'est rattachée à cette oeuvre comme traducteur.');
    }

    private function editAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('editTranslators')
            ->label('Modifier les traducteurs')
            ->icon('heroicon-m-pencil-square')
            ->visible(fn () => ! $this->isReadOnly() && auth()->user()?->can('update', $this->getOwnerRecord()))
            ->modalHeading('Traducteurs de l\'oeuvre')
            ->modalSubmitActionLabel('Enregistrer')
            ->fillForm(fn () => ['entries' => TranslatorEditor::entries($this->getOwnerRecord()->refresh())])
            ->form([
                Forms\Components\Repeater::make('entries')
                    ->label('Traducteurs, puis réviseurs')
                    ->helperText('Deux personnes de même rôle ont travaillé ensemble. Sans personne choisie : traducteur inconnu (« ? »).')
                    ->schema([
                        Forms\Components\Hidden::make('text'),
                        Forms\Components\Select::make('author_id')
                            ->label('Personne')
                            ->placeholder('? (inconnu)')
                            ->searchable()
                            ->searchPrompt('Tapez un nom et / ou un prénom')
                            ->getSearchResultsUsing(fn (string $search) => self::search($search))
                            ->getOptionLabelUsing(fn ($value) => ($author = Author::find($value)) ? self::optionLabel($author) : null)
                            ->helperText(fn (Get $get) => blank($get('author_id')) && filled($get('text'))
                                ? "Écrit « {$get('text')} », sans fiche : à choisir ou à créer, sinon le nom reste en texte." : null)
                            ->live()
                            ->createOptionModalHeading('Nouveau traducteur')
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nom')->required()->maxLength(32),
                                Forms\Components\TextInput::make('first_name')->label('Prénom')->maxLength(32),
                            ])
                            ->createOptionUsing(function (array $data) {
                                [$author, $created] = TranslatorEditor::person($data['name'], $data['first_name'] ?? null);
                                Notification::make()->success()
                                    ->title($created ? "Fiche créée : {$author->fullName}" : "Fiche existante reprise : {$author->fullName}")
                                    ->send();

                                return $author->id;
                            }),
                        Forms\Components\Select::make('stage')
                            ->label('Rôle')
                            ->options(self::roles())
                            ->default(1)
                            ->selectablePlaceholder(false)
                            ->required(),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->addActionLabel('Ajouter un traducteur ou un réviseur'),
            ])
            ->action(function (array $data, Tables\Actions\Action $action) {
                try {
                    TranslatorEditor::save($this->getOwnerRecord()->refresh(), $data['entries'] ?? []);
                } catch (\InvalidArgumentException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                // Le libellé affiché dans l'onglet principal suit
                $this->dispatch('translators-updated');
                Notification::make()->success()->title('Traducteurs enregistrés')->send();
            });
    }

    /** @return array<int, string> id => nom ; chaque mot doit figurer dans le nom ou le prénom */
    private static function search(string $search): array
    {
        $query = Author::query();
        foreach (preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn ($q) => $q->where('name', 'like', "%$word%")->orWhere('first_name', 'like', "%$word%"));
        }

        return $query->orderBy('name')->orderBy('first_name')->limit(50)->get()
            ->mapWithKeys(fn (Author $author) => [$author->id => self::optionLabel($author)])->all();
    }

    /** Numéro de fiche : distingue les homonymes */
    private static function optionLabel(Author $author): string
    {
        return "{$author->fullName} (n° {$author->id})";
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Support\RecordHistory;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Section;
use App\Enums\UserRole;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'Inscrit';
    protected static ?string $pluralModelLabel = 'Inscrits';
    protected static ?string $navigationLabel = 'Inscrits';
    protected static ?int $navigationSort = 6;
    protected static ?string $navigationGroup  = 'Site';

//    protected static ?string $maxContentWidth = '3xl'; Ne marche plus avec 3.x

    // table column or eloquent accessor
    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string | Htmlable
    {
        return "User : " . $record->name;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(64),
                        Forms\Components\Select::make('role')
                            ->enum(UserRole::class)
                            ->options(UserRole::class)
                            ->default(UserRole::USER->value)
                            // Le rôle d'administrateur système n'est donné que par un administrateur système
                            // (et n'est retiré que par lui : voir UserPolicy)
                            ->disableOptionWhen(fn ($value) => $value === UserRole::SYSADMIN->value && ! auth()->user()->hasSysAdminRole())
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                $value = $value instanceof UserRole ? $value->value : $value;
                                if ($value === UserRole::SYSADMIN->value && ! auth()->user()->hasSysAdminRole()) {
                                    $fail('Seul un administrateur système peut donner ce rôle.');
                                }
                            })
                            ->required(),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(64),
                        Forms\Components\DateTimePicker::make('email_verified_at'),
                        Forms\Components\TextInput::make('password')
                            ->label('Mot de passe')
                            ->password()
                            // Le navigateur ne doit pas y mettre de lui-même le mot de passe de l'administrateur
                            ->autocomplete('new-password')
                            // Obligatoire à la création seulement : laissé vide en modification, il n'est pas changé
                            ->required(fn (string $operation) => $operation === 'create')
                            ->helperText(fn (string $operation) => $operation === 'edit' ? 'Laisser vide pour ne pas le changer.' : null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                            ->maxLength(64),
                        // Champs masqués par le modèle, donc toujours vides ici : ne pas les effacer en enregistrant la fiche
                        Forms\Components\Textarea::make('two_factor_secret')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->maxLength(65535)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('two_factor_recovery_codes')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->maxLength(65535)
                            ->columnSpanFull(),
                        Forms\Components\DateTimePicker::make('two_factor_confirmed_at'),
                        Forms\Components\TextInput::make('current_team_id')
                            ->numeric(),
                        Forms\Components\TextInput::make('profile_photo_path')
                            ->maxLength(2048),
                    ])
                    ->columns(2),

                RecordHistory::section()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('role')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('two_factor_confirmed_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('current_team_id')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('profile_photo_path')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('j M Y')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('créé par')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour le')
                    ->dateTime('j M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('editor.name')
                    ->label('par')
                    ->sortable(),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('Supprimé le')
                    ->dateTime('j M Y')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('destroyer.name')
                    ->label('par')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }    
    
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}

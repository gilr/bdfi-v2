<?php

namespace App\Filament\Resources\IllustratorResource\Pages;

use App\Filament\Resources\IllustratorResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Actions;

class ViewIllustrator extends ViewRecord
{
    protected static string $resource = IllustratorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label ('Retour liste')
                ->url(static::getResource()::getUrl())
                ->button()
                ->color('info'),
            Actions\EditAction::make(),
        ];
    }
}

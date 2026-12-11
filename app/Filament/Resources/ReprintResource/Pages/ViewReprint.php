<?php

namespace App\Filament\Resources\ReprintResource\Pages;

use App\Filament\Resources\ReprintResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Actions;

class ViewReprint extends ViewRecord
{
    protected static string $resource = ReprintResource::class;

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

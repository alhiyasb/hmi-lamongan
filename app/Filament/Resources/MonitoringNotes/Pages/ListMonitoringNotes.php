<?php

namespace App\Filament\Resources\MonitoringNotes\Pages;

use App\Filament\Resources\MonitoringNotes\MonitoringNoteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMonitoringNotes extends ListRecords
{
    protected static string $resource = MonitoringNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

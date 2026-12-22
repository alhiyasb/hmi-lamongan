<?php

namespace App\Filament\Resources\MonitoringNotes\Pages;

use App\Filament\Resources\MonitoringNotes\MonitoringNoteResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMonitoringNote extends ViewRecord
{
    protected static string $resource = MonitoringNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ...MonitoringNoteResource::workflowActions(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Periods\Pages;

use App\Filament\Resources\Periods\PeriodResource;
use App\Models\Period;
use Filament\Resources\Pages\EditRecord;

class EditPeriod extends EditRecord
{
    protected static string $resource = PeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function afterSave(): void
    {
        $record = $this->record;

        if ($record instanceof Period && $record->is_active) {
            Period::query()
                ->whereKeyNot($record->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }
    }
}

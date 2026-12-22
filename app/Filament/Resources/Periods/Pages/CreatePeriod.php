<?php

namespace App\Filament\Resources\Periods\Pages;

use App\Filament\Resources\Periods\PeriodResource;
use App\Models\Period;
use Filament\Resources\Pages\CreateRecord;

class CreatePeriod extends CreateRecord
{
    protected static string $resource = PeriodResource::class;

    protected function afterCreate(): void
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

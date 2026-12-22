<?php

namespace App\Filament\Widgets;

use App\Enums\MonitoringSeverity;
use App\Filament\Resources\Programs\ProgramResource;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\User;
use App\Support\DashboardUnitScope;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class OpenMonitoringNotesWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Tindak Lanjut Catatan Pemantauan';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DashboardUnitScope::canView(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<MonitoringNote> $query */
                $query = MonitoringNote::query()
                    ->with(['unit', 'program'])
                    ->where('follow_up_required', true)
                    ->whereNull('resolved_at');

                return DashboardUnitScope::apply($query, auth()->user());
            })
            ->defaultSort('due_date', 'asc')
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada tindak lanjut pemantauan yang terbuka')
            ->columns([
                TextColumn::make('program.title')
                    ->label('Program Kerja')
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->visible(fn (): bool => ($user = auth()->user()) instanceof User && $user->hasCabangScope()),

                TextColumn::make('severity')
                    ->label('Tingkat')
                    ->badge()
                    ->formatStateUsing(fn (MonitoringSeverity $state): string => $state->label())
                    ->color(fn (MonitoringSeverity $state): string => match ($state) {
                        MonitoringSeverity::Info => 'info',
                        MonitoringSeverity::Warning => 'warning',
                        MonitoringSeverity::Critical => 'danger',
                    }),

                TextColumn::make('note')
                    ->label('Catatan')
                    ->limit(70)
                    ->wrap(),

                TextColumn::make('due_date')
                    ->label('Tenggat')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view_program')
                    ->label('Lihat Program')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(function (MonitoringNote $record): string {
                        $program = $record->program;

                        return $program instanceof Program
                            ? ProgramResource::getUrl('view', ['record' => $program])
                            : '#';
                    })
                    ->visible(function (MonitoringNote $record): bool {
                        $user = auth()->user();
                        $program = $record->program;

                        return $user instanceof User
                            && $program instanceof Program
                            && $user->can('view', $program);
                    }),
            ]);
    }
}

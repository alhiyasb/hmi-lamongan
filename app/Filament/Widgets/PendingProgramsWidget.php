<?php

namespace App\Filament\Widgets;

use App\Enums\ProgramStatus;
use App\Filament\Resources\Programs\ProgramResource;
use App\Models\Program;
use App\Models\User;
use App\Support\DashboardUnitScope;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingProgramsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Program Menunggu Persetujuan';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DashboardUnitScope::canView(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<Program> $query */
                $query = Program::query()
                    ->with(['unit', 'period'])
                    ->where('status', ProgramStatus::Submitted);

                return DashboardUnitScope::apply($query, auth()->user());
            })
            ->defaultSort('submitted_at', 'asc')
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada program menunggu persetujuan')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Program')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->visible(fn (): bool => ($user = auth()->user()) instanceof User && $user->hasCabangScope()),

                TextColumn::make('period.name')
                    ->label('Periode'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProgramStatus $state): string => $state->label())
                    ->color('warning'),

                TextColumn::make('submitted_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view_program')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Program $record): string => ProgramResource::getUrl('view', ['record' => $record]))
                    ->visible(fn (Program $record): bool => ($user = auth()->user()) instanceof User && $user->can('view', $record)),
            ]);
    }
}

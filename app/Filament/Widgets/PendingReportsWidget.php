<?php

namespace App\Filament\Widgets;

use App\Enums\ActivityReportStatus;
use App\Filament\Resources\ActivityReports\ActivityReportResource;
use App\Models\ActivityReport;
use App\Models\User;
use App\Support\DashboardUnitScope;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingReportsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Laporan Menunggu Tinjauan';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DashboardUnitScope::canView(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<ActivityReport> $query */
                $query = ActivityReport::query()
                    ->with(['unit', 'program'])
                    ->where('status', ActivityReportStatus::Submitted);

                return DashboardUnitScope::apply($query, auth()->user());
            })
            ->defaultSort('submitted_at', 'asc')
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada laporan menunggu tinjauan')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Laporan')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('program.title')
                    ->label('Program Kerja')
                    ->wrap(),

                TextColumn::make('unit.name')
                    ->label('Unit')
                    ->visible(fn (): bool => ($user = auth()->user()) instanceof User && $user->hasCabangScope()),

                TextColumn::make('activity_date')
                    ->label('Tanggal Kegiatan')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('submitted_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view_report')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (ActivityReport $record): string => ActivityReportResource::getUrl('view', ['record' => $record]))
                    ->visible(fn (ActivityReport $record): bool => ($user = auth()->user()) instanceof User && $user->can('view', $record)),
            ]);
    }
}

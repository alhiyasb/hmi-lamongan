<?php

namespace App\Filament\Widgets;

use App\Enums\ProgramStatus;
use App\Models\Program;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProgramOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $query = Program::query();

        // Filter otomatis sesuai unit untuk Admin Komisariat & Pengurus
        if (($user->isAdminKomisariat() || $user->isPengurus()) && $user->unit_id !== null) {
            $query->where('unit_id', $user->unit_id);
        }

        $total = (clone $query)->count();
        $menungguValidasi = (clone $query)->where('status', ProgramStatus::Submitted)->count();
        $berjalan = (clone $query)->whereIn('status', [ProgramStatus::Approved, ProgramStatus::InProgress])->count();
        $selesai = (clone $query)->where('status', ProgramStatus::Completed)->count();

        return [
            Stat::make('Total Proker', $total)
                ->description('Seluruh program kerja terdaftar')
                ->color('primary'),

            Stat::make('Menunggu Validasi', $menungguValidasi)
                ->description('Perlu ditinjau / disetujui')
                ->color($menungguValidasi > 0 ? 'warning' : 'gray'),

            Stat::make('Sedang Berjalan', $berjalan)
                ->description('Sudah disetujui / dalam pelaksanaan')
                ->color('info'),

            Stat::make('Selesai', $selesai)
                ->description('Progres telah mencapai 100%')
                ->color('success'),
        ];
    }
}
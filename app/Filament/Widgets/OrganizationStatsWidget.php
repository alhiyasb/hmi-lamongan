<?php

namespace App\Filament\Widgets;

use App\Enums\ActivityReportStatus;
use App\Enums\MonitoringSeverity;
use App\Enums\PostStatus;
use App\Enums\ProgramStatus;
use App\Models\ActivityReport;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MonitoringNote;
use App\Models\Post;
use App\Models\Program;
use App\Models\User;
use App\Support\DashboardUnitScope;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrganizationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Ringkasan Organisasi';

    public static function canView(): bool
    {
        return DashboardUnitScope::canView(auth()->user());
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = auth()->user();
        $isCabang = $user instanceof User && $user->hasCabangScope();
        $now = now();

        $totalPrograms = DashboardUnitScope::apply(Program::query(), $user)->count();
        $runningPrograms = DashboardUnitScope::apply(
            Program::query()->where('status', ProgramStatus::InProgress),
            $user,
        )->count();
        $submittedPrograms = DashboardUnitScope::apply(
            Program::query()->where('status', ProgramStatus::Submitted),
            $user,
        )->count();
        $revisionPrograms = DashboardUnitScope::apply(
            Program::query()->where('status', ProgramStatus::RevisionRequested),
            $user,
        )->count();

        $submittedReports = DashboardUnitScope::apply(
            ActivityReport::query()->where('status', ActivityReportStatus::Submitted),
            $user,
        )->count();
        $revisionReports = DashboardUnitScope::apply(
            ActivityReport::query()->where('status', ActivityReportStatus::RevisionRequested),
            $user,
        )->count();

        $openNotes = DashboardUnitScope::apply(
            MonitoringNote::query()
                ->where('follow_up_required', true)
                ->whereNull('resolved_at'),
            $user,
        )->count();
        $criticalNotes = DashboardUnitScope::apply(
            MonitoringNote::query()
                ->where('follow_up_required', true)
                ->whereNull('resolved_at')
                ->where('severity', MonitoringSeverity::Critical),
            $user,
        )->count();

        $draftPosts = DashboardUnitScope::apply(
            Post::query()->where('status', PostStatus::Draft),
            $user,
        )->count();
        $draftEvents = DashboardUnitScope::apply(
            Event::query()->where('is_published', false),
            $user,
        )->count();
        $draftGalleries = DashboardUnitScope::apply(
            Gallery::query()->where('is_published', false),
            $user,
        )->count();
        $draftDocuments = DashboardUnitScope::apply(
            Document::query()->where('is_published', false),
            $user,
        )->count();
        $totalDraftContent = $draftPosts + $draftEvents + $draftGalleries + $draftDocuments;

        $publishedPosts = DashboardUnitScope::apply(
            Post::query()
                ->where('status', PostStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now),
            $user,
        )->count();
        $publishedEvents = DashboardUnitScope::apply(
            Event::query()->where('is_published', true),
            $user,
        )->count();
        $publishedGalleries = DashboardUnitScope::apply(
            Gallery::query()->where('is_published', true),
            $user,
        )->count();
        $publishedDocuments = DashboardUnitScope::apply(
            Document::query()
                ->where('is_published', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now),
            $user,
        )->count();
        $totalPublishedContent = $publishedPosts + $publishedEvents + $publishedGalleries + $publishedDocuments;

        return [
            Stat::make('Program Berjalan', (string) $runningPrograms)
                ->description("{$totalPrograms} total · {$revisionPrograms} perlu revisi")
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('primary'),

            Stat::make('Program Diajukan', (string) $submittedPrograms)
                ->description($isCabang ? 'Menunggu persetujuan cabang' : 'Menunggu tinjauan cabang')
                ->icon(Heroicon::OutlinedClock)
                ->color($submittedPrograms > 0 ? 'warning' : 'gray'),

            Stat::make('Laporan Menunggu Tinjauan', (string) $submittedReports)
                ->description("{$revisionReports} perlu revisi")
                ->icon(Heroicon::OutlinedDocumentCheck)
                ->color($submittedReports > 0 ? 'warning' : 'gray'),

            Stat::make('Tindak Lanjut Pemantauan', (string) $openNotes)
                ->description("{$criticalNotes} kritis")
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color($criticalNotes > 0 ? 'danger' : ($openNotes > 0 ? 'warning' : 'success')),

            Stat::make('Konten Publik Draf', (string) $totalDraftContent)
                ->description("{$draftPosts} berita · {$draftEvents} agenda · {$draftGalleries} galeri · {$draftDocuments} dokumen")
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray'),

            Stat::make('Konten Publik Terbit', (string) $totalPublishedContent)
                ->description("{$publishedPosts} berita · {$publishedEvents} agenda · {$publishedGalleries} galeri · {$publishedDocuments} dokumen")
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('success'),
        ];
    }
}

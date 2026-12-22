<?php

use App\Enums\ActivityReportStatus;
use App\Enums\MonitoringSeverity;
use App\Enums\PostStatus;
use App\Enums\ProgramStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\OpenMonitoringNotesWidget;
use App\Filament\Widgets\OrganizationStatsWidget;
use App\Filament\Widgets\PendingProgramsWidget;
use App\Filament\Widgets\PendingReportsWidget;
use App\Models\ActivityReport;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MonitoringNote;
use App\Models\Period;
use App\Models\Post;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use App\Support\DashboardUnitScope;
use Livewire\Livewire;

it('menutup akses widget secara fail-closed untuk tamu dan admin komisariat tanpa unit', function (): void {
    expect(DashboardUnitScope::canView(null))->toBeFalse();

    $brokenKomisariat = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => null,
    ]);

    expect(DashboardUnitScope::canView($brokenKomisariat))->toBeFalse();
});

it('mengisolasi metrik statistik dashboard berdasarkan cakupan unit dan menyaring jadwal masa depan', function (): void {
    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $period = Period::factory()->create();

    $adminA = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitA->id]);
    $adminB = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitB->id]);
    $cabang = User::factory()->create(['role' => UserRole::AdminCabang, 'unit_id' => null]);
    $pemantau = User::factory()->create(['role' => UserRole::Pemantau, 'unit_id' => null]);

    $progARun = Program::factory()->create([
        'unit_id' => $unitA->id,
        'period_id' => $period->id,
        'created_by' => $adminA->id,
        'status' => ProgramStatus::InProgress,
    ]);
    $progASub = Program::factory()->create([
        'unit_id' => $unitA->id,
        'period_id' => $period->id,
        'created_by' => $adminA->id,
        'status' => ProgramStatus::Submitted,
    ]);
    $progBRun = Program::factory()->create([
        'unit_id' => $unitB->id,
        'period_id' => $period->id,
        'created_by' => $adminB->id,
        'status' => ProgramStatus::InProgress,
    ]);

    ActivityReport::factory()->create([
        'program_id' => $progARun->id,
        'unit_id' => $unitA->id,
        'submitted_by' => $adminA->id,
        'status' => ActivityReportStatus::Submitted,
    ]);
    ActivityReport::factory()->create([
        'program_id' => $progBRun->id,
        'unit_id' => $unitB->id,
        'submitted_by' => $adminB->id,
        'status' => ActivityReportStatus::Submitted,
    ]);

    MonitoringNote::factory()->create([
        'program_id' => $progASub->id,
        'unit_id' => $unitA->id,
        'author_id' => $cabang->id,
        'severity' => MonitoringSeverity::Critical,
        'follow_up_required' => true,
        'resolved_at' => null,
    ]);
    MonitoringNote::factory()->create([
        'program_id' => $progBRun->id,
        'unit_id' => $unitB->id,
        'author_id' => $cabang->id,
        'severity' => MonitoringSeverity::Critical,
        'follow_up_required' => true,
        'resolved_at' => null,
    ]);

    // Konten publik Unit A: 1 draf berita, 1 terbit berita, 1 berita terjadwal masa depan (tidak dihitung terbit)
    Post::factory()->create(['unit_id' => $unitA->id, 'author_id' => $adminA->id, 'status' => PostStatus::Draft, 'published_at' => null]);
    Post::factory()->create(['unit_id' => $unitA->id, 'author_id' => $adminA->id, 'status' => PostStatus::Published, 'published_at' => now()->subHour()]);
    Post::factory()->create(['unit_id' => $unitA->id, 'author_id' => $adminA->id, 'status' => PostStatus::Published, 'published_at' => now()->addDay()]);

    // Konten publik Unit B: 1 agenda terbit, 1 galeri draf, 1 dokumen terbit
    Event::factory()->create(['unit_id' => $unitB->id, 'created_by' => $adminB->id, 'is_published' => true]);
    Gallery::factory()->create(['unit_id' => $unitB->id, 'uploaded_by' => $adminB->id, 'is_published' => false]);
    Document::factory()->create(['unit_id' => $unitB->id, 'uploaded_by' => $adminB->id, 'is_published' => true, 'published_at' => now()->subMinute()]);

    $this->actingAs($adminA);
    Livewire::test(OrganizationStatsWidget::class)
        ->assertOk()
        ->assertSee('2 total · 0 perlu revisi')
        ->assertSee('1 berita · 0 agenda · 0 galeri · 0 dokumen')
        ->assertSee('1 kritis');

    $this->actingAs($pemantau);
    Livewire::test(OrganizationStatsWidget::class)
        ->assertOk()
        ->assertSee('3 total · 0 perlu revisi')
        ->assertSee('1 berita · 0 agenda · 1 galeri · 0 dokumen')
        ->assertSee('1 berita · 1 agenda · 0 galeri · 1 dokumen')
        ->assertSee('2 kritis');
});

it('mengisolasi tabel program diajukan, laporan diajukan, dan catatan pemantauan terbuka', function (): void {
    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $period = Period::factory()->create();

    $adminA = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitA->id]);
    $adminB = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitB->id]);
    $cabang = User::factory()->create(['role' => UserRole::AdminCabang, 'unit_id' => null]);

    $progASub = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id, 'status' => ProgramStatus::Submitted, 'submitted_at' => now()->subHours(2)]);
    $progADraft = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id, 'status' => ProgramStatus::Draft]);
    $progBSub = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id, 'status' => ProgramStatus::Submitted, 'submitted_at' => now()->subHour()]);

    $repASub = ActivityReport::factory()->create(['program_id' => $progASub->id, 'unit_id' => $unitA->id, 'submitted_by' => $adminA->id, 'status' => ActivityReportStatus::Submitted, 'submitted_at' => now()->subHours(2)]);
    $repAApp = ActivityReport::factory()->create(['program_id' => $progASub->id, 'unit_id' => $unitA->id, 'submitted_by' => $adminA->id, 'status' => ActivityReportStatus::Approved]);
    $repBSub = ActivityReport::factory()->create(['program_id' => $progBSub->id, 'unit_id' => $unitB->id, 'submitted_by' => $adminB->id, 'status' => ActivityReportStatus::Submitted, 'submitted_at' => now()->subHour()]);

    $noteAOpen = MonitoringNote::factory()->create(['program_id' => $progASub->id, 'unit_id' => $unitA->id, 'author_id' => $cabang->id, 'follow_up_required' => true, 'resolved_at' => null, 'due_date' => now()->addDays(2)]);
    $noteAResolved = MonitoringNote::factory()->create(['program_id' => $progASub->id, 'unit_id' => $unitA->id, 'author_id' => $cabang->id, 'follow_up_required' => true, 'resolved_at' => now()->subDay()]);
    $noteAInfo = MonitoringNote::factory()->create(['program_id' => $progASub->id, 'unit_id' => $unitA->id, 'author_id' => $cabang->id, 'follow_up_required' => false, 'resolved_at' => null]);
    $noteBOpen = MonitoringNote::factory()->create(['program_id' => $progBSub->id, 'unit_id' => $unitB->id, 'author_id' => $cabang->id, 'follow_up_required' => true, 'resolved_at' => null, 'due_date' => now()->addDays(3)]);

    $this->actingAs($adminA);

    Livewire::test(PendingProgramsWidget::class)
        ->assertCanSeeTableRecords([$progASub])
        ->assertCanNotSeeTableRecords([$progADraft, $progBSub]);

    Livewire::test(PendingReportsWidget::class)
        ->assertCanSeeTableRecords([$repASub])
        ->assertCanNotSeeTableRecords([$repAApp, $repBSub]);

    Livewire::test(OpenMonitoringNotesWidget::class)
        ->assertCanSeeTableRecords([$noteAOpen])
        ->assertCanNotSeeTableRecords([$noteAResolved, $noteAInfo, $noteBOpen]);

    $this->actingAs($cabang);

    Livewire::test(PendingProgramsWidget::class)
        ->assertCanSeeTableRecords([$progASub, $progBSub])
        ->assertCanNotSeeTableRecords([$progADraft]);

    Livewire::test(PendingReportsWidget::class)
        ->assertCanSeeTableRecords([$repASub, $repBSub])
        ->assertCanNotSeeTableRecords([$repAApp]);

    Livewire::test(OpenMonitoringNotesWidget::class)
        ->assertCanSeeTableRecords([$noteAOpen, $noteBOpen])
        ->assertCanNotSeeTableRecords([$noteAResolved, $noteAInfo]);

    $this->get('/admin')->assertOk();
});

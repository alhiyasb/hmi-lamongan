<?php

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\ActivityReport;
use App\Models\Attachment;
use App\Models\Division;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MonitoringNote;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('admin komisariat terisolasi pada unitnya sendiri (T-01)', function () {
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat])->create();
    $adminA = User::factory()->adminKomisariat($unitA)->create();

    $programA = Program::factory()->for($unitA)->create();
    $programB = Program::factory()->for($unitB)->create();
    $stageA = ProgramStage::factory()->for($programA)->create();
    $stageB = ProgramStage::factory()->for($programB)->create();
    $reportA = ActivityReport::factory()->for($programA)->create();
    $reportB = ActivityReport::factory()->for($programB)->create();
    $attachmentA = Attachment::factory()->for($programA, 'attachable')->create();
    $attachmentB = Attachment::factory()->for($programB, 'attachable')->create();
    $noteA = MonitoringNote::factory()->for($programA)->create();
    $noteB = MonitoringNote::factory()->for($programB)->create();
    $officerB = Officer::factory()->for($unitB)->create();
    $postB = Post::factory()->for($unitB)->create();
    $eventB = Event::factory()->for($unitB)->create();
    $galleryB = Gallery::factory()->for($unitB)->create();
    $documentB = Document::factory()->for($unitB)->create();

    expect(Gate::forUser($adminA)->allows('view', $programA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('update', $programA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('submit', $programA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('update', $stageA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('view', $reportA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('download', $attachmentA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('view', $noteA))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('view', $programB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $programB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('submit', $programB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('view', $stageB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $stageB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('view', $reportB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('download', $attachmentB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('view', $noteB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('view', $officerB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $postB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $eventB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $galleryB))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('update', $documentB))->toBeFalse();
});

test('admin komisariat tidak dapat menyetujui, menerbitkan, menulis catatan pemantauan, atau mengelola akun', function () {
    $unit = Unit::factory()->state(['type' => UnitType::Komisariat])->create();
    $admin = User::factory()->adminKomisariat($unit)->create();
    $program = Program::factory()->for($unit)->create();
    $report = ActivityReport::factory()->for($program)->create();
    $post = Post::factory()->for($unit)->create();
    $event = Event::factory()->for($unit)->create();
    $gallery = Gallery::factory()->for($unit)->create();
    $document = Document::factory()->for($unit)->create();

    expect(Gate::forUser($admin)->allows('review', $program))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('review', $report))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', MonitoringNote::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('publish', $post))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('publish', $event))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('publish', $gallery))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('publish', $document))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', User::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Unit::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Period::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Division::class))->toBeFalse();
});

test('pemantau hanya baca lintas unit sedangkan admin cabang dan super admin dibedakan haknya', function () {
    $unit = Unit::factory()->state(['type' => UnitType::Komisariat])->create();
    $pemantau = User::factory()->pemantau()->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $otherUser = User::factory()->create();

    $program = Program::factory()->for($unit)->create();
    $report = ActivityReport::factory()->for($program)->create();
    $post = Post::factory()->for($unit)->create();

    expect(Gate::forUser($pemantau)->allows('view', $program))->toBeTrue()
        ->and(Gate::forUser($pemantau)->allows('view', $report))->toBeTrue()
        ->and(Gate::forUser($pemantau)->allows('create', Program::class))->toBeFalse()
        ->and(Gate::forUser($pemantau)->allows('update', $program))->toBeFalse()
        ->and(Gate::forUser($pemantau)->allows('review', $program))->toBeFalse()
        ->and(Gate::forUser($pemantau)->allows('publish', $post))->toBeFalse()
        ->and(Gate::forUser($pemantau)->allows('create', MonitoringNote::class))->toBeFalse()
        ->and(Gate::forUser($adminCabang)->allows('review', $program))->toBeTrue()
        ->and(Gate::forUser($adminCabang)->allows('review', $report))->toBeTrue()
        ->and(Gate::forUser($adminCabang)->allows('publish', $post))->toBeTrue()
        ->and(Gate::forUser($adminCabang)->allows('create', MonitoringNote::class))->toBeTrue()
        ->and(Gate::forUser($adminCabang)->allows('create', User::class))->toBeFalse()
        ->and(Gate::forUser($adminCabang)->allows('create', Unit::class))->toBeFalse()
        ->and(Gate::forUser($adminCabang)->allows('delete', $program))->toBeFalse()
        ->and(Gate::forUser($superAdmin)->allows('create', User::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('deactivate', $otherUser))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('deactivate', $superAdmin))->toBeFalse()
        ->and(Gate::forUser($superAdmin)->allows('create', Unit::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('delete', $otherUser))->toBeFalse();
});

test('perintah hmi:create-super-admin membuat akun valid dan menolak password lemah atau email duplikat', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();

    $this->artisan('hmi:create-super-admin')
        ->expectsQuestion('Nama lengkap', 'Admin Utama')
        ->expectsQuestion('Email', '  Admin@HMILamongan.test ')
        ->expectsQuestion('Password (min. 12 karakter, kombinasi huruf besar/kecil, angka, simbol)', 'Kuat!2026#Lamongan')
        ->expectsQuestion('Konfirmasi password', 'Kuat!2026#Lamongan')
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin@hmilamongan.test')->firstOrFail();

    expect($admin->role)->toBe(UserRole::SuperAdmin)
        ->and($admin->unit_id)->toBe($cabang->id)
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Kuat!2026#Lamongan', $admin->password))->toBeTrue();

    $this->artisan('hmi:create-super-admin')
        ->expectsQuestion('Nama lengkap', 'Admin Kedua')
        ->expectsQuestion('Email', 'lemah@hmilamongan.test')
        ->expectsQuestion('Password (min. 12 karakter, kombinasi huruf besar/kecil, angka, simbol)', 'password123')
        ->expectsQuestion('Konfirmasi password', 'password123')
        ->assertFailed();

    $this->artisan('hmi:create-super-admin')
        ->expectsQuestion('Nama lengkap', 'Duplikat')
        ->expectsQuestion('Email', 'admin@hmilamongan.test')
        ->expectsQuestion('Password (min. 12 karakter, kombinasi huruf besar/kecil, angka, simbol)', 'Kuat!2026#Lamongan')
        ->expectsQuestion('Konfirmasi password', 'Kuat!2026#Lamongan')
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
});

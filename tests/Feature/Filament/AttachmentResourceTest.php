<?php

use App\Enums\AttachmentCategory;
use App\Enums\AttachmentVisibility;
use App\Enums\UnitType;
use App\Filament\Resources\Attachments\Pages\CreateAttachment;
use App\Filament\Resources\Attachments\Pages\EditAttachment;
use App\Filament\Resources\Attachments\Pages\ListAttachments;
use App\Filament\Resources\Attachments\Pages\ViewAttachment;
use App\Models\Attachment;
use App\Models\Period;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('unggah lampiran valid menyimpan ke disk privat dengan checksum dan menolak lintas unit atau svg', function () {
    Storage::fake('local');

    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);

    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    $validPdf = UploadedFile::fake()->createWithContent('proposal-lk1.pdf', $pdfContent);

    Livewire::actingAs($adminA)
        ->test(CreateAttachment::class)
        ->fillForm([
            'attachable_type' => Program::class,
            'attachable_id' => $programB->id,
            'category' => AttachmentCategory::Proposal->value,
            'uploaded_file' => $validPdf,
        ])
        ->call('create')
        ->assertHasFormErrors(['attachable_id']);

    expect(Attachment::query()->count())->toBe(0);

    $svgFile = UploadedFile::fake()->createWithContent('bahaya.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    Livewire::actingAs($adminA)
        ->test(CreateAttachment::class)
        ->fillForm([
            'attachable_type' => Program::class,
            'attachable_id' => $programA->id,
            'category' => AttachmentCategory::Photo->value,
            'uploaded_file' => $svgFile,
        ])
        ->call('create')
        ->assertHasFormErrors(['uploaded_file']);

    expect(Attachment::query()->count())->toBe(0);

    Livewire::actingAs($adminA)
        ->test(CreateAttachment::class)
        ->fillForm([
            'attachable_type' => Program::class,
            'attachable_id' => $programA->id,
            'category' => AttachmentCategory::Proposal->value,
            'original_name' => 'Proposal LK1.pdf',
            'uploaded_file' => UploadedFile::fake()->createWithContent('proposal-lk1.pdf', $pdfContent),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $attachment = Attachment::query()->firstOrFail();

    expect($attachment->unit_id)->toBe($unitA->id)
        ->and($attachment->uploaded_by)->toBe($adminA->id)
        ->and($attachment->disk)->toBe('local')
        ->and($attachment->visibility)->toBe(AttachmentVisibility::Private)
        ->and($attachment->mime_type)->toBe('application/pdf')
        ->and($attachment->checksum_sha256)->toBe(hash('sha256', $pdfContent))
        ->and($attachment->size_bytes)->toBe(strlen($pdfContent));

    Storage::disk('local')->assertExists($attachment->path);

    Livewire::actingAs($adminA)
        ->test(EditAttachment::class, ['record' => $attachment->getRouteKey()])
        ->fillForm([
            'original_name' => 'Proposal LK1 Revisi.pdf',
            'category' => AttachmentCategory::Document->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $updated = $attachment->fresh();

    expect($updated?->original_name)->toBe('Proposal LK1 Revisi.pdf')
        ->and($updated?->category)->toBe(AttachmentCategory::Document)
        ->and($updated?->path)->toBe($attachment->path)
        ->and($updated?->checksum_sha256)->toBe($attachment->checksum_sha256);
});

test('endpoint unduh lampiran menerapkan autentikasi, isolasi unit, header aman, dan visibilitas khusus cabang', function () {
    Storage::fake('local');

    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $pemantau = User::factory()->pemantau()->create();
    $inactive = User::factory()->adminCabang()->inactive()->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $path = "attachments/{$unitA->id}/test-file.pdf";
    $content = "%PDF-1.4\n%%EOF\n";
    Storage::disk('local')->put($path, $content);

    $attachment = Attachment::factory()->create([
        'unit_id' => $unitA->id,
        'uploaded_by' => $adminA->id,
        'attachable_type' => Program::class,
        'attachable_id' => $programA->id,
        'disk' => 'local',
        'path' => $path,
        'original_name' => 'dokumen-rahasia.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => strlen($content),
        'visibility' => AttachmentVisibility::Private,
    ]);

    $url = route('attachments.download', $attachment);

    $this->get($url)->assertRedirect();
    $this->actingAs($adminB)->get($url)->assertForbidden();
    $this->actingAs($inactive)->get($url)->assertRedirect();

    $response = $this->actingAs($adminA)->get($url);
    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', 'attachment; filename=dokumen-rahasia.pdf');

    $this->actingAs($pemantau)->get($url)->assertOk();
    $this->actingAs($adminCabang)->get($url)->assertOk();

    Livewire::actingAs($adminA)
        ->test(ListAttachments::class)
        ->assertTableActionHidden('toggle_visibility', $attachment);

    Livewire::actingAs($adminCabang)
        ->test(ViewAttachment::class, ['record' => $attachment->getRouteKey()])
        ->callAction('toggle_visibility')
        ->assertHasNoActionErrors();

    expect($attachment->fresh()?->visibility)->toBe(AttachmentVisibility::Public);
});

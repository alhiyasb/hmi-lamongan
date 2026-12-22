<?php

use App\Enums\DocumentCategory;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Filament\Resources\Documents\Pages\ViewDocument;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Resources\Galleries\Pages\ViewGallery;
use App\Filament\Resources\Officers\Pages\ListOfficers;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function tinyPngBinary(): string
{
    $decoded = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

    return is_string($decoded) ? $decoded : '';
}

function tinyPdfBinary(): string
{
    return "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
}

it('mengisolasi daftar 5 konten publik untuk admin komisariat', function (): void {
    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $period = Period::factory()->create();

    $adminA = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unitA->id,
    ]);

    $officerA = Officer::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id]);
    $officerB = Officer::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id]);

    $postA = Post::factory()->create(['unit_id' => $unitA->id, 'author_id' => $adminA->id]);
    $postB = Post::factory()->create(['unit_id' => $unitB->id, 'author_id' => $adminA->id]);

    $eventA = Event::factory()->create(['unit_id' => $unitA->id, 'created_by' => $adminA->id]);
    $eventB = Event::factory()->create(['unit_id' => $unitB->id, 'created_by' => $adminA->id]);

    $galleryA = Gallery::factory()->create(['unit_id' => $unitA->id, 'uploaded_by' => $adminA->id]);
    $galleryB = Gallery::factory()->create(['unit_id' => $unitB->id, 'uploaded_by' => $adminA->id]);

    $docA = Document::factory()->create(['unit_id' => $unitA->id, 'uploaded_by' => $adminA->id]);
    $docB = Document::factory()->create(['unit_id' => $unitB->id, 'uploaded_by' => $adminA->id]);

    $this->actingAs($adminA);

    Livewire::test(ListOfficers::class)
        ->assertCanSeeTableRecords([$officerA])
        ->assertCanNotSeeTableRecords([$officerB]);

    Livewire::test(ListPosts::class)
        ->assertCanSeeTableRecords([$postA])
        ->assertCanNotSeeTableRecords([$postB]);

    Livewire::test(ListEvents::class)
        ->assertCanSeeTableRecords([$eventA])
        ->assertCanNotSeeTableRecords([$eventB]);

    Livewire::test(ListGalleries::class)
        ->assertCanSeeTableRecords([$galleryA])
        ->assertCanNotSeeTableRecords([$galleryB]);

    Livewire::test(ListDocuments::class)
        ->assertCanSeeTableRecords([$docA])
        ->assertCanNotSeeTableRecords([$docB]);
});

it('mengunggah galeri dan dokumen sebagai draf privat dengan checksum', function (): void {
    Storage::fake('local');

    $unit = Unit::factory()->create();
    $admin = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unit->id,
    ]);

    $this->actingAs($admin);

    $png = UploadedFile::fake()->createWithContent('kegiatan.png', tinyPngBinary());
    Livewire::test(CreateGallery::class)
        ->fillForm([
            'title' => 'Foto LK 1',
            'caption' => 'Pembukaan kaderisasi',
            'sort_order' => 1,
            'uploaded_image' => $png,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $gallery = Gallery::query()->where('title', 'Foto LK 1')->firstOrFail();
    expect($gallery->unit_id)->toBe($unit->id)
        ->and($gallery->uploaded_by)->toBe($admin->id)
        ->and($gallery->is_published)->toBeFalse()
        ->and(str_starts_with($gallery->image_path, 'galleries/'))->toBeTrue();
    Storage::disk('local')->assertExists($gallery->image_path);

    $pdf = UploadedFile::fake()->createWithContent('panduan-lk1.pdf', tinyPdfBinary());
    Livewire::test(CreateDocument::class)
        ->fillForm([
            'category' => DocumentCategory::Panduan->value,
            'title' => 'Panduan LK 1',
            'slug' => 'panduan-lk-1',
            'description' => 'Panduan resmi',
            'uploaded_file' => $pdf,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $document = Document::query()->where('slug', 'panduan-lk-1')->firstOrFail();
    expect($document->unit_id)->toBe($unit->id)
        ->and($document->uploaded_by)->toBe($admin->id)
        ->and($document->is_published)->toBeFalse()
        ->and($document->published_at)->toBeNull()
        ->and($document->mime_type)->toBe('application/pdf')
        ->and(strlen((string) $document->checksum_sha256))->toBe(64);
    Storage::disk('local')->assertExists($document->file_path);
});

it('membatasi publish hanya untuk admin cabang dan super admin serta membersihkan file saat hapus', function (): void {
    Storage::fake('local');

    $unit = Unit::factory()->create();
    $komisariat = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unit->id,
    ]);
    $cabang = User::factory()->create([
        'role' => UserRole::AdminCabang,
        'unit_id' => null,
    ]);

    $galleryPath = 'galleries/test-cleanup.png';
    $docPath = 'documents/test-cleanup.pdf';
    Storage::disk('local')->put($galleryPath, tinyPngBinary());
    Storage::disk('local')->put($docPath, tinyPdfBinary());

    $gallery = Gallery::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $komisariat->id,
        'image_path' => $galleryPath,
    ]);
    $document = Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $komisariat->id,
        'file_path' => $docPath,
    ]);

    $this->actingAs($komisariat);
    Livewire::test(ViewGallery::class, ['record' => $gallery->getRouteKey()])
        ->assertActionHidden('publish')
        ->assertActionHidden('delete');

    Livewire::test(ViewDocument::class, ['record' => $document->getRouteKey()])
        ->assertActionHidden('publish')
        ->assertActionHidden('delete');

    $this->actingAs($cabang);
    Livewire::test(ViewGallery::class, ['record' => $gallery->getRouteKey()])
        ->callAction('publish');

    Livewire::test(ViewDocument::class, ['record' => $document->getRouteKey()])
        ->callAction('publish', data: [
            'published_at' => now()->subMinute()->toDateTimeString(),
        ]);

    expect($gallery->fresh()->is_published)->toBeTrue()
        ->and($document->fresh()->is_published)->toBeTrue();

    Livewire::test(ViewGallery::class, ['record' => $gallery->getRouteKey()])
        ->callAction('delete');
    Livewire::test(ViewDocument::class, ['record' => $document->getRouteKey()])
        ->callAction('delete');

    Storage::disk('local')->assertMissing($galleryPath);
    Storage::disk('local')->assertMissing($docPath);
});

it('mengamankan unduhan dokumen dan media draf, terjadwal, serta lintas unit', function (): void {
    Storage::fake('local');

    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $adminA = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitA->id]);
    $adminB = User::factory()->create(['role' => UserRole::AdminKomisariat, 'unit_id' => $unitB->id]);

    $docPath = 'documents/rahasia.pdf';
    $imgPath = 'posts/sampul.png';
    Storage::disk('local')->put($docPath, tinyPdfBinary());
    Storage::disk('local')->put($imgPath, tinyPngBinary());

    $doc = Document::factory()->create([
        'unit_id' => $unitA->id,
        'uploaded_by' => $adminA->id,
        'file_path' => $docPath,
        'is_published' => false,
        'published_at' => null,
    ]);

    $post = Post::factory()->create([
        'unit_id' => $unitA->id,
        'author_id' => $adminA->id,
        'cover_image_path' => $imgPath,
        'status' => PostStatus::Published,
        'published_at' => now()->addDay(),
    ]);

    $this->get(route('documents.download', $doc))->assertNotFound();
    $this->get(route('media.show', ['type' => 'post', 'id' => $post->id]))->assertNotFound();

    $this->actingAs($adminB)
        ->get(route('documents.download', $doc))
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get(route('documents.download', $doc))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $doc->forceFill(['is_published' => true, 'published_at' => now()->subMinute()])->save();
    $post->forceFill(['published_at' => now()->subMinute()])->save();

    auth()->logout();

    $this->get(route('documents.download', $doc))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->get(route('media.show', ['type' => 'post', 'id' => $post->id]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('menolak unggahan SVG dan program lintas unit', function (): void {
    Storage::fake('local');

    $svg = UploadedFile::fake()->createWithContent(
        'bahaya.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    );

    expect(fn () => SafeUpload::store(
        $svg,
        'galleries',
        SafeUpload::IMAGE_MIME_EXTENSIONS,
        SafeUpload::MAX_IMAGE_BYTES,
        'uploaded_image',
    ))->toThrow(ValidationException::class);

    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $programB = Program::factory()->create(['unit_id' => $unitB->id]);

    expect(fn () => ContentScope::resolveProgramId($programB->id, $unitA->id))
        ->toThrow(ValidationException::class);
});

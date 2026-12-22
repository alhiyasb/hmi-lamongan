<?php

use App\Enums\PostCategory;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ViewEvent;
use App\Filament\Resources\Officers\Pages\CreateOfficer;
use App\Filament\Resources\Officers\Pages\EditOfficer;
use App\Filament\Resources\Officers\Pages\ViewOfficer;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ViewPost;
use App\Models\Event;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use App\Support\SafeUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function workflowTinyPng(): string
{
    $decoded = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

    return is_string($decoded) ? $decoded : '';
}

it('mengelola alur pengurus termasuk ganti foto, hapus foto, toggle aktif, dan pembersihan berkas', function (): void {
    Storage::fake('local');

    $unit = Unit::factory()->create();
    $period = Period::factory()->create();
    $komisariat = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unit->id,
    ]);
    $cabang = User::factory()->create([
        'role' => UserRole::AdminCabang,
        'unit_id' => null,
    ]);

    $this->actingAs($komisariat);

    $fotoAwal = UploadedFile::fake()->createWithContent('awal.png', workflowTinyPng());
    Livewire::test(CreateOfficer::class)
        ->fillForm([
            'period_id' => $period->id,
            'sort_order' => 2,
            'name' => 'Budi Santoso',
            'position' => 'Ketua Umum',
            'bio' => 'Pengurus periode berjalan',
            'uploaded_photo' => $fotoAwal,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $officer = Officer::query()->where('name', 'Budi Santoso')->firstOrFail();
    $oldPath = $officer->photo_path;

    expect($officer->unit_id)->toBe($unit->id)
        ->and($officer->is_active)->toBeTrue()
        ->and($oldPath)->not->toBeNull();
    Storage::disk('local')->assertExists((string) $oldPath);

    $fotoBaru = UploadedFile::fake()->createWithContent('baru.png', workflowTinyPng());
    Livewire::test(EditOfficer::class, ['record' => $officer->getRouteKey()])
        ->fillForm([
            'position' => 'Ketua Umum Terpilih',
            'uploaded_photo' => $fotoBaru,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $officer->refresh();
    $newPath = $officer->photo_path;

    expect($officer->position)->toBe('Ketua Umum Terpilih')
        ->and($newPath)->not->toBeNull()
        ->and($newPath)->not->toBe($oldPath);
    Storage::disk('local')->assertMissing((string) $oldPath);
    Storage::disk('local')->assertExists((string) $newPath);

    auth()->logout();
    $this->get(route('media.show', ['type' => 'officer', 'id' => $officer->id]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($komisariat);
    Livewire::test(ViewOfficer::class, ['record' => $officer->getRouteKey()])
        ->callAction('toggle_active');

    expect($officer->fresh()?->is_active)->toBeFalse();

    auth()->logout();
    $this->get(route('media.show', ['type' => 'officer', 'id' => $officer->id]))
        ->assertNotFound();

    $this->actingAs($komisariat);
    Livewire::test(EditOfficer::class, ['record' => $officer->getRouteKey()])
        ->fillForm([
            'remove_photo' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($officer->fresh()?->photo_path)->toBeNull();
    Storage::disk('local')->assertMissing((string) $newPath);

    $this->actingAs($cabang);
    $fotoHapus = UploadedFile::fake()->createWithContent('hapus.png', workflowTinyPng());
    Livewire::test(EditOfficer::class, ['record' => $officer->getRouteKey()])
        ->fillForm(['uploaded_photo' => $fotoHapus])
        ->call('save')
        ->assertHasNoFormErrors();

    $pathBeforeDelete = (string) $officer->fresh()?->photo_path;
    Storage::disk('local')->assertExists($pathBeforeDelete);

    Livewire::test(ViewOfficer::class, ['record' => $officer->getRouteKey()])
        ->callAction('delete');

    expect(Officer::query()->whereKey($officer->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($pathBeforeDelete);
});

it('mengelola alur berita mulai draf, normalisasi slug, terbit, tarik draf, arsip, dan ganti sampul', function (): void {
    Storage::fake('local');

    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $adminA = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unitA->id,
    ]);
    $adminB = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unitB->id,
    ]);
    $cabang = User::factory()->create([
        'role' => UserRole::AdminCabang,
        'unit_id' => null,
    ]);

    $this->actingAs($adminA);

    $coverAwal = UploadedFile::fake()->createWithContent('sampul1.png', workflowTinyPng());
    Livewire::test(CreatePost::class)
        ->fillForm([
            'category' => PostCategory::Berita->value,
            'title' => 'Seminar Kaderisasi 2026!',
            'slug' => 'Seminar Kaderisasi 2026!',
            'excerpt' => 'Ringkasan kegiatan',
            'body' => 'Isi berita lengkap untuk pengujian.',
            'uploaded_cover' => $coverAwal,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::query()->where('slug', 'seminar-kaderisasi-2026')->firstOrFail();
    $oldCover = (string) $post->cover_image_path;

    expect($post->unit_id)->toBe($unitA->id)
        ->and($post->author_id)->toBe($adminA->id)
        ->and($post->status)->toBe(PostStatus::Draft)
        ->and($post->published_at)->toBeNull();
    Storage::disk('local')->assertExists($oldCover);

    Livewire::test(ViewPost::class, ['record' => $post->getRouteKey()])
        ->assertActionHidden('publish')
        ->assertActionHidden('archive')
        ->assertActionHidden('delete');

    $coverBaru = UploadedFile::fake()->createWithContent('sampul2.png', workflowTinyPng());
    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['uploaded_cover' => $coverBaru])
        ->call('save')
        ->assertHasNoFormErrors();

    $post->refresh();
    $newCover = (string) $post->cover_image_path;
    Storage::disk('local')->assertMissing($oldCover);
    Storage::disk('local')->assertExists($newCover);

    auth()->logout();
    $this->get(route('media.show', ['type' => 'post', 'id' => $post->id]))->assertNotFound();

    $this->actingAs($adminB)
        ->get(route('media.show', ['type' => 'post', 'id' => $post->id]))
        ->assertForbidden();

    $this->actingAs($cabang);
    Livewire::test(ViewPost::class, ['record' => $post->getRouteKey()])
        ->callAction('publish', data: [
            'published_at' => now()->subMinute()->toDateTimeString(),
        ]);

    $post->refresh();
    expect($post->status)->toBe(PostStatus::Published)
        ->and($post->published_at)->not->toBeNull();

    auth()->logout();
    $this->get(route('media.show', ['type' => 'post', 'id' => $post->id]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($cabang);
    Livewire::test(ViewPost::class, ['record' => $post->getRouteKey()])
        ->callAction('unpublish');

    expect($post->fresh()?->status)->toBe(PostStatus::Draft)
        ->and($post->fresh()?->published_at)->toBeNull();

    Livewire::test(ViewPost::class, ['record' => $post->getRouteKey()])
        ->callAction('archive');

    expect($post->fresh()?->status)->toBe(PostStatus::Archived);

    auth()->logout();
    $this->get(route('media.show', ['type' => 'post', 'id' => $post->id]))->assertNotFound();

    $this->actingAs($cabang);
    Livewire::test(ViewPost::class, ['record' => $post->getRouteKey()])
        ->callAction('delete');

    expect(Post::query()->whereKey($post->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($newCover);
});

it('memvalidasi agenda dan mengelola publikasi, poster, serta penolakan program lintas unit', function (): void {
    Storage::fake('local');

    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();
    $programA = Program::factory()->create(['unit_id' => $unitA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id]);

    $adminA = User::factory()->create([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => $unitA->id,
    ]);
    $cabang = User::factory()->create([
        'role' => UserRole::AdminCabang,
        'unit_id' => null,
    ]);

    $this->actingAs($adminA);

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'program_id' => $programB->id,
            'title' => 'Agenda Lintas Unit',
            'slug' => 'agenda-lintas-unit',
            'starts_at' => '2026-12-25 10:00',
            'ends_at' => '2026-12-25 09:00',
            'registration_url' => 'javascript:alert(1)',
        ])
        ->call('create')
        ->assertHasFormErrors(['program_id', 'ends_at', 'registration_url']);

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'title' => 'Agenda Skema FTP',
            'slug' => 'agenda-skema-ftp',
            'starts_at' => '2026-12-25 10:00',
            'registration_url' => 'ftp://contoh.test/daftar',
        ])
        ->call('create')
        ->assertHasFormErrors(['registration_url']);

    $posterAwal = UploadedFile::fake()->createWithContent('poster1.png', workflowTinyPng());
    Livewire::test(CreateEvent::class)
        ->fillForm([
            'program_id' => $programA->id,
            'title' => 'Diskusi Publik Akhir Tahun',
            'slug' => 'diskusi-publik-akhir-tahun',
            'location' => 'Lamongan',
            'starts_at' => '2026-12-28 09:00',
            'ends_at' => '2026-12-28 12:00',
            'registration_url' => 'https://contoh.test/daftar',
            'description' => 'Terbuka untuk kader.',
            'uploaded_cover' => $posterAwal,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::query()->where('slug', 'diskusi-publik-akhir-tahun')->firstOrFail();
    $oldPoster = (string) $event->cover_image_path;

    expect($event->unit_id)->toBe($unitA->id)
        ->and($event->program_id)->toBe($programA->id)
        ->and($event->created_by)->toBe($adminA->id)
        ->and($event->is_published)->toBeFalse();
    Storage::disk('local')->assertExists($oldPoster);

    Livewire::test(ViewEvent::class, ['record' => $event->getRouteKey()])
        ->assertActionHidden('publish')
        ->assertActionHidden('delete');

    $posterBaru = UploadedFile::fake()->createWithContent('poster2.png', workflowTinyPng());
    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm(['uploaded_cover' => $posterBaru])
        ->call('save')
        ->assertHasNoFormErrors();

    $event->refresh();
    $newPoster = (string) $event->cover_image_path;
    Storage::disk('local')->assertMissing($oldPoster);
    Storage::disk('local')->assertExists($newPoster);

    auth()->logout();
    $this->get(route('media.show', ['type' => 'event', 'id' => $event->id]))->assertNotFound();

    $this->actingAs($cabang);
    Livewire::test(ViewEvent::class, ['record' => $event->getRouteKey()])
        ->callAction('publish');

    expect($event->fresh()?->is_published)->toBeTrue();

    auth()->logout();
    $this->get(route('media.show', ['type' => 'event', 'id' => $event->id]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($cabang);
    Livewire::test(ViewEvent::class, ['record' => $event->getRouteKey()])
        ->callAction('unpublish');

    expect($event->fresh()?->is_published)->toBeFalse();

    Livewire::test(ViewEvent::class, ['record' => $event->getRouteKey()])
        ->callAction('delete');

    expect(Event::query()->whereKey($event->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($newPoster);
});

it('memvalidasi path traversal, nama berkas, MIME palsu, dan batas ukuran pada SafeUpload', function (): void {
    Storage::fake('local');

    expect(SafeUpload::isSafePath('documents/abc.pdf', 'documents'))->toBeTrue()
        ->and(SafeUpload::isSafePath('documents/../secrets.env', 'documents'))->toBeFalse()
        ->and(SafeUpload::isSafePath('documents\\abc.pdf', 'documents'))->toBeFalse()
        ->and(SafeUpload::isSafePath("documents/abc\0.pdf", 'documents'))->toBeFalse()
        ->and(SafeUpload::isSafePath('posts/abc.png', 'documents'))->toBeFalse()
        ->and(SafeUpload::isSafePath(null, 'documents'))->toBeFalse()
        ->and(SafeUpload::sanitizeFilename("../../evil\"\n.pdf", 'pdf'))->toBe('evil.pdf')
        ->and(SafeUpload::sanitizeFilename('..', 'pdf'))->toBe('berkas.pdf');

    $pdfDisguisedAsPng = UploadedFile::fake()->createWithContent(
        'palsu.png',
        "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n",
    );

    expect(fn () => SafeUpload::store(
        $pdfDisguisedAsPng,
        'posts',
        SafeUpload::IMAGE_MIME_EXTENSIONS,
        SafeUpload::MAX_IMAGE_BYTES,
        'uploaded_cover',
    ))->toThrow(ValidationException::class);

    $oversizedPng = UploadedFile::fake()->createWithContent(
        'besar.png',
        workflowTinyPng().str_repeat('A', SafeUpload::MAX_IMAGE_BYTES + 16),
    );

    expect(fn () => SafeUpload::store(
        $oversizedPng,
        'posts',
        SafeUpload::IMAGE_MIME_EXTENSIONS,
        SafeUpload::MAX_IMAGE_BYTES,
        'uploaded_cover',
    ))->toThrow(ValidationException::class);
});

<?php

use App\Enums\DocumentCategory;
use App\Enums\PostCategory;
use App\Enums\PostStatus;
use App\Models\Division;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('konten publik default tersembunyi dan scope published menyaring jadwal masa depan', function () {
    $draftPost = Post::factory()->create();
    $futurePost = Post::factory()->create();
    $futurePost->forceFill([
        'status' => PostStatus::Published,
        'published_at' => now()->addDay(),
    ])->save();
    $publishedPost = Post::factory()->published()->create();

    Event::factory()->create();
    Event::factory()->published()->create();

    Gallery::factory()->create();
    Gallery::factory()->published()->create();

    $draftDocument = Document::factory()->create();
    $futureDocument = Document::factory()->create();
    $futureDocument->forceFill([
        'is_published' => true,
        'published_at' => now()->addDay(),
    ])->save();
    $publishedDocument = Document::factory()->published()->create();

    $division = Division::factory()->create();
    Officer::factory()->for($division)->create();
    Officer::factory()->inactive()->create();

    expect($draftPost->status)->toBe(PostStatus::Draft)
        ->and($draftPost->category)->toBe(PostCategory::Berita)
        ->and($draftDocument->category)->toBe(DocumentCategory::Panduan)
        ->and(Post::query()->published()->pluck('id')->all())->toBe([$publishedPost->id])
        ->and(Event::query()->published()->count())->toBe(1)
        ->and(Gallery::query()->published()->count())->toBe(1)
        ->and(Document::query()->published()->pluck('id')->all())->toBe([$publishedDocument->id])
        ->and(Officer::query()->active()->count())->toBe(1);
});

test('agenda dan galeri yang ditautkan ke proker mewarisi unit proker', function () {
    $program = Program::factory()->create();
    $event = Event::factory()->for($program)->create();
    $gallery = Gallery::factory()->for($program)->create();

    expect($event->unit_id)->toBe($program->unit_id)
        ->and($gallery->unit_id)->toBe($program->unit_id)
        ->and($event->program?->is($program))->toBeTrue()
        ->and($gallery->program?->is($program))->toBeTrue();
});

test('relasi periode, proker, penulis, dan unit konten publik dilindungi restrictOnDelete', function () {
    $period = Period::factory()->create();
    Officer::factory()->for($period)->create();

    $programWithEvent = Program::factory()->create();
    Event::factory()->for($programWithEvent)->create();

    $programWithGallery = Program::factory()->create();
    Gallery::factory()->for($programWithGallery)->create();

    $author = User::factory()->create();
    Post::factory()->for($author, 'author')->create();

    $unit = Unit::factory()->create();
    Document::factory()->for($unit)->create();

    expect(fn () => $period->delete())->toThrow(QueryException::class)
        ->and(fn () => $programWithEvent->delete())->toThrow(QueryException::class)
        ->and(fn () => $programWithGallery->delete())->toThrow(QueryException::class)
        ->and(fn () => $author->delete())->toThrow(QueryException::class)
        ->and(fn () => $unit->delete())->toThrow(QueryException::class);
});

test('kolom sensitif konten publik dan path berkas terlindungi dari mass assignment', function () {
    $otherUnit = Unit::factory()->create();
    $otherUser = User::factory()->create();

    $officer = Officer::factory()->create();
    $officer->refresh();
    $officerUnitId = $officer->unit_id;
    $officer->fill([
        'name' => 'Pengurus Baru',
        'unit_id' => $otherUnit->id,
        'photo_path' => 'evil/photo.php',
        'is_active' => false,
    ]);

    expect($officer->name)->toBe('Pengurus Baru')
        ->and($officer->unit_id)->toBe($officerUnitId)
        ->and($officer->photo_path)->toBeNull()
        ->and($officer->is_active)->toBeTrue();

    $post = Post::factory()->create();
    $post->refresh();
    $postUnitId = $post->unit_id;
    $postAuthorId = $post->author_id;
    $post->fill([
        'title' => 'Berita Diperbarui',
        'unit_id' => $otherUnit->id,
        'author_id' => $otherUser->id,
        'cover_image_path' => 'evil/cover.php',
        'status' => PostStatus::Published,
        'published_at' => now(),
    ]);

    expect($post->title)->toBe('Berita Diperbarui')
        ->and($post->unit_id)->toBe($postUnitId)
        ->and($post->author_id)->toBe($postAuthorId)
        ->and($post->cover_image_path)->toBeNull()
        ->and($post->status)->toBe(PostStatus::Draft)
        ->and($post->published_at)->toBeNull();

    $event = Event::factory()->create();
    $event->refresh();
    $eventUnitId = $event->unit_id;
    $eventCreatorId = $event->created_by;
    $event->fill([
        'title' => 'Agenda Diperbarui',
        'unit_id' => $otherUnit->id,
        'created_by' => $otherUser->id,
        'cover_image_path' => 'evil/event.php',
        'is_published' => true,
    ]);

    expect($event->title)->toBe('Agenda Diperbarui')
        ->and($event->unit_id)->toBe($eventUnitId)
        ->and($event->created_by)->toBe($eventCreatorId)
        ->and($event->cover_image_path)->toBeNull()
        ->and($event->is_published)->toBeFalse();

    $gallery = Gallery::factory()->create();
    $gallery->refresh();
    $galleryUnitId = $gallery->unit_id;
    $galleryUploaderId = $gallery->uploaded_by;
    $galleryImagePath = $gallery->image_path;
    $gallery->fill([
        'title' => 'Galeri Diperbarui',
        'unit_id' => $otherUnit->id,
        'uploaded_by' => $otherUser->id,
        'image_path' => 'evil/gallery.php',
        'is_published' => true,
    ]);

    expect($gallery->title)->toBe('Galeri Diperbarui')
        ->and($gallery->unit_id)->toBe($galleryUnitId)
        ->and($gallery->uploaded_by)->toBe($galleryUploaderId)
        ->and($gallery->image_path)->toBe($galleryImagePath)
        ->and($gallery->is_published)->toBeFalse();

    $document = Document::factory()->create();
    $document->refresh();
    $documentUnitId = $document->unit_id;
    $documentUploaderId = $document->uploaded_by;
    $documentFilePath = $document->file_path;
    $documentSize = $document->size_bytes;
    $documentChecksum = $document->checksum_sha256;
    $document->fill([
        'title' => 'Dokumen Diperbarui',
        'unit_id' => $otherUnit->id,
        'uploaded_by' => $otherUser->id,
        'file_path' => 'evil/doc.php',
        'mime_type' => 'text/x-php',
        'size_bytes' => 1,
        'checksum_sha256' => str_repeat('b', 64),
        'published_at' => now(),
        'is_published' => true,
    ]);

    expect($document->title)->toBe('Dokumen Diperbarui')
        ->and($document->unit_id)->toBe($documentUnitId)
        ->and($document->uploaded_by)->toBe($documentUploaderId)
        ->and($document->file_path)->toBe($documentFilePath)
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->size_bytes)->toBe($documentSize)
        ->and($document->checksum_sha256)->toBe($documentChecksum)
        ->and($document->published_at)->toBeNull()
        ->and($document->is_published)->toBeFalse();
});

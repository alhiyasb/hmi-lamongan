<?php

use App\Enums\DocumentCategory;
use App\Enums\PostCategory;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Unit;
use App\Models\User;
use App\Services\PublicContentService;

it('menyajikan data beranda yang hanya berisi konten terbit dan pengurus aktif periode berjalan', function (): void {
    $unit = Unit::factory()->create();
    $activePeriod = Period::factory()->create(['is_active' => true, 'starts_at' => '2026-01-01']);
    $oldPeriod = Period::factory()->create(['is_active' => false, 'starts_at' => '2025-01-01']);
    $author = User::factory()->create(['role' => UserRole::AdminCabang, 'unit_id' => null]);

    $publishedPost = Post::factory()->create([
        'unit_id' => $unit->id,
        'author_id' => $author->id,
        'status' => PostStatus::Published,
        'published_at' => now()->subHour(),
        'category' => PostCategory::Berita,
    ]);
    Post::factory()->create([
        'unit_id' => $unit->id,
        'author_id' => $author->id,
        'status' => PostStatus::Draft,
    ]);
    Post::factory()->create([
        'unit_id' => $unit->id,
        'author_id' => $author->id,
        'status' => PostStatus::Published,
        'published_at' => now()->addDay(),
    ]);

    $upcomingEvent = Event::factory()->create([
        'unit_id' => $unit->id,
        'created_by' => $author->id,
        'is_published' => true,
        'starts_at' => now()->addDays(5),
    ]);
    Event::factory()->create([
        'unit_id' => $unit->id,
        'created_by' => $author->id,
        'is_published' => true,
        'starts_at' => now()->subDays(2),
    ]);
    Event::factory()->create([
        'unit_id' => $unit->id,
        'created_by' => $author->id,
        'is_published' => false,
        'starts_at' => now()->addDays(3),
    ]);

    $publishedGallery = Gallery::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'is_published' => true,
    ]);
    Gallery::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'is_published' => false,
    ]);

    $publishedDoc = Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'category' => DocumentCategory::Sk,
        'is_published' => true,
        'published_at' => now()->subMinute(),
    ]);
    Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'category' => DocumentCategory::Sk,
        'is_published' => false,
    ]);

    $activeOfficer = Officer::factory()->create([
        'unit_id' => $unit->id,
        'period_id' => $activePeriod->id,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    Officer::factory()->create([
        'unit_id' => $unit->id,
        'period_id' => $activePeriod->id,
        'is_active' => false,
    ]);
    Officer::factory()->create([
        'unit_id' => $unit->id,
        'period_id' => $oldPeriod->id,
        'is_active' => true,
    ]);

    $service = app(PublicContentService::class);
    $home = $service->home();

    expect($home['active_period']?->id)->toBe($activePeriod->id)
        ->and($home['latest_posts']->pluck('id')->all())->toBe([$publishedPost->id])
        ->and($home['upcoming_events']->pluck('id')->all())->toBe([$upcomingEvent->id])
        ->and($home['featured_galleries']->pluck('id')->all())->toBe([$publishedGallery->id])
        ->and($home['latest_documents']->pluck('id')->all())->toBe([$publishedDoc->id])
        ->and($home['active_officers']->pluck('id')->all())->toBe([$activeOfficer->id]);
});

it('memfilter kategori berita dan dokumen serta mengembalikan null untuk slug draf', function (): void {
    $unit = Unit::factory()->create();
    $author = User::factory()->create(['role' => UserRole::AdminCabang, 'unit_id' => null]);

    $opini = Post::factory()->create([
        'unit_id' => $unit->id,
        'author_id' => $author->id,
        'category' => PostCategory::Opini,
        'status' => PostStatus::Published,
        'published_at' => now()->subHour(),
    ]);
    $draft = Post::factory()->create([
        'unit_id' => $unit->id,
        'author_id' => $author->id,
        'category' => PostCategory::Berita,
        'status' => PostStatus::Draft,
    ]);

    $panduan = Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'category' => DocumentCategory::Panduan,
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);
    Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $author->id,
        'category' => DocumentCategory::AdArt,
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);

    $service = app(PublicContentService::class);

    expect($service->paginatePosts(PostCategory::Opini)->total())->toBe(1)
        ->and($service->findPublishedPost($opini->slug)?->id)->toBe($opini->id)
        ->and($service->findPublishedPost($draft->slug))->toBeNull()
        ->and($service->paginateDocuments(DocumentCategory::Panduan)->items()[0]->id)->toBe($panduan->id);
});

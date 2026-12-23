<?php

use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Post;
use App\Services\PublicContentService;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Support\Facades\Storage;

it('mengisi data contoh dev secara idempoten dan terbaca oleh PublicContentService', function (): void {
    Storage::fake('local');

    $this->seed(DemoContentSeeder::class);
    $this->seed(DemoContentSeeder::class);

    expect(Officer::query()->count())->toBe(4)
        ->and(Post::query()->count())->toBe(4)
        ->and(Event::query()->count())->toBe(3)
        ->and(Gallery::query()->count())->toBe(3)
        ->and(Document::query()->count())->toBe(2);

    $home = app(PublicContentService::class)->home();

    expect($home['latest_posts'])->toHaveCount(3)
        ->and($home['upcoming_events'])->toHaveCount(2)
        ->and($home['featured_galleries'])->toHaveCount(3)
        ->and($home['latest_documents'])->toHaveCount(2)
        ->and($home['active_officers'])->toHaveCount(4);

    Storage::disk('local')->assertExists('documents/panduan-administrasi-demo.pdf');
    Storage::disk('local')->assertExists('posts/demo-post.png');
});

<?php

namespace App\Services;

use App\Enums\DocumentCategory;
use App\Enums\PostCategory;
use App\Enums\UnitType;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PublicContentService
{
    /**
     * Ringkasan data matang untuk halaman beranda publik.
     *
     * @return array{
     *     active_period: ?Period,
     *     latest_posts: Collection<int, Post>,
     *     external_posts: array<int, array<string, mixed>>,
     *     upcoming_events: Collection<int, Event>,
     *     featured_galleries: Collection<int, Gallery>,
     *     latest_documents: Collection<int, Document>,
     *     active_officers: Collection<int, Officer>,
     *     komisariat_count: int,
     *     kader_count: int,
     *     post_count: int,
     *     document_count: int
     * }
     */
    public function home(): array
    {
        $activePeriod = $this->activePeriod();

        return [
            'active_period' => $activePeriod,
            'latest_posts' => $this->latestPosts(6),
            'external_posts' => $this->externalPosts(6),
            'upcoming_events' => $this->upcomingEvents(4),
            'featured_galleries' => $this->latestGalleries(6),
            'latest_documents' => $this->latestDocuments(5),
            'active_officers' => $this->activeOfficers($activePeriod?->id, 8),
            'komisariat_count' => Unit::query()->where('type', UnitType::Komisariat)->where('is_active', true)->count(),
            'kader_count' => Officer::query()->where('is_active', true)->count(),
            'post_count' => Post::query()->published()->count(),
            'document_count' => Document::query()->published()->count(),
        ];
    }

    /**
     * Mengambil berita eksternal dari WordPress REST API (dengan cache 30 menit).
     *
     * @return array<int, array{
     *     title: string,
     *     url: string,
     *     excerpt: string,
     *     image: ?string,
     *     published_at: ?Carbon,
     *     source: string
     * }>
     */
public function externalPosts(int $limit = 6, string $search = 'hmi lamongan'): array
    {
        $url = env('EXTERNAL_NEWS_API_URL');

        if (empty($url)) {
            return [];
        }

        $cacheKey = 'external_news_posts_' . md5($url . $limit . $search);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(10)->get($url, [
                '_embed' => 1,
                'per_page' => $limit,
                'search' => $search,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $items = $response->json();

            if (! is_array($items) || empty($items)) {
                return [];
            }

            $host = parse_url($url, PHP_URL_HOST) ?: 'Berita Eksternal';

            $posts = collect($items)->map(function (array $item) use ($host) {
                $title = html_entity_decode(strip_tags($item['title']['rendered'] ?? ''));
                $excerpt = html_entity_decode(strip_tags($item['excerpt']['rendered'] ?? ''));
                $image = $item['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null;

                return [
                    'title' => trim($title),
                    'url' => $item['link'] ?? '#',
                    'excerpt' => Str::limit(trim($excerpt), 120),
                    'image' => $image,
                    'published_at' => isset($item['date']) ? Carbon::parse($item['date'])->translatedFormat('d M Y') : null,
                    'source' => $host,
                ];
            })->values()->all();

            Cache::put($cacheKey, $posts, now()->addMinutes(30));

            return $posts;
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    public function activePeriod(): ?Period
    {
        return Period::query()
            ->where('is_active', true)
            ->orderByDesc('starts_at')
            ->first();
    }

    /**
     * @return Collection<int, Post>
     */
    public function latestPosts(int $limit = 6): Collection
    {
        return Post::query()
            ->published()
            ->with(['unit:id,name,slug', 'author:id,name'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function paginatePosts(?PostCategory $category = null, int $perPage = 12): LengthAwarePaginator
    {
        return Post::query()
            ->published()
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->with(['unit:id,name,slug', 'author:id,name'])
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    public function findPublishedPost(string $slug): ?Post
    {
        return Post::query()
            ->published()
            ->where('slug', $slug)
            ->with(['unit:id,name,slug', 'author:id,name'])
            ->first();
    }

    /**
     * @return Collection<int, Event>
     */
    public function upcomingEvents(int $limit = 6): Collection
    {
        return Event::query()
            ->published()
            ->where('starts_at', '>=', now())
            ->with(['unit:id,name,slug', 'program:id,title,slug'])
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function paginateEvents(bool $upcomingOnly = false, int $perPage = 12): LengthAwarePaginator
    {
        return Event::query()
            ->published()
            ->when($upcomingOnly, fn ($query) => $query->where('starts_at', '>=', now()))
            ->with(['unit:id,name,slug', 'program:id,title,slug'])
            ->orderBy($upcomingOnly ? 'starts_at' : 'starts_at', $upcomingOnly ? 'asc' : 'desc')
            ->paginate($perPage);
    }

    public function findPublishedEvent(string $slug): ?Event
    {
        return Event::query()
            ->published()
            ->where('slug', $slug)
            ->with(['unit:id,name,slug', 'program:id,title,slug'])
            ->first();
    }

    /**
     * @return Collection<int, Gallery>
     */
    public function latestGalleries(int $limit = 8): Collection
    {
        return Gallery::query()
            ->published()
            ->with(['unit:id,name,slug', 'program:id,title,slug'])
            ->orderByDesc('taken_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Gallery>
     */
    public function paginateGalleries(int $perPage = 16): LengthAwarePaginator
    {
        return Gallery::query()
            ->published()
            ->with(['unit:id,name,slug', 'program:id,title,slug'])
            ->orderByDesc('taken_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, Document>
     */
    public function latestDocuments(int $limit = 5): Collection
    {
        return Document::query()
            ->published()
            ->with(['unit:id,name,slug'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Document>
     */
    public function paginateDocuments(?DocumentCategory $category = null, int $perPage = 12): LengthAwarePaginator
    {
        return Document::query()
            ->published()
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->with(['unit:id,name,slug'])
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, Officer>
     */
    public function activeOfficers(?int $periodId = null, ?int $limit = null): Collection
    {
        $query = Officer::query()
            ->where('is_active', true)
            ->when($periodId !== null, fn ($q) => $q->where('period_id', $periodId))
            ->with(['unit:id,name,slug', 'period:id,name,is_active'])
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
<?php

namespace App\Services;

use App\Enums\DocumentCategory;
use App\Enums\PostCategory;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PublicContentService
{
    /**
     * Ringkasan data matang untuk halaman beranda publik.
     *
     * @return array{
     *     active_period: ?Period,
     *     latest_posts: Collection<int, Post>,
     *     upcoming_events: Collection<int, Event>,
     *     featured_galleries: Collection<int, Gallery>,
     *     latest_documents: Collection<int, Document>,
     *     active_officers: Collection<int, Officer>
     * }
     */
    public function home(): array
    {
        $activePeriod = $this->activePeriod();

        return [
            'active_period' => $activePeriod,
            'latest_posts' => $this->latestPosts(6),
            'upcoming_events' => $this->upcomingEvents(4),
            'featured_galleries' => $this->latestGalleries(6),
            'latest_documents' => $this->latestDocuments(5),
            'active_officers' => $this->activeOfficers($activePeriod?->id, 8),
        ];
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

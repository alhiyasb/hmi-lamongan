<x-layouts.public title="Berita — HMI Cabang Lamongan">
{{-- Header --}}
<section class="bg-hmi-dark pt-32 pb-16 text-white">
    <div class="mx-auto max-w-5xl px-6 text-center sm:px-8">
        <h1 class="mt-3 text-4xl font-extrabold tracking-tight sm:text-5xl">Berita & Informasi</h1>
        <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
            Kabar terbaru seputar kegiatan, gagasan, dan pergerakan Himpunan Mahasiswa Islam Cabang Lamongan.
        </p>
    </div>
</section>

    @php
        $all_news = collect($posts->items())->map(function ($post) {
            return [
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'image' => $post->cover_image_path ? route('media.show', ['type' => 'post', 'id' => $post->id]) : null,
                'label' => $post->category->label(),
                'date' => $post->published_at?->translatedFormat('d M Y'),
                'url' => route('berita.show', $post->slug),
                'external' => false,
            ];
        })->concat(
            collect($external_posts ?? [])->map(function ($post) {
                return [
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'image' => $post['image'],
                    'label' => $post['source'] ?? 'Berita Eksternal',
                    'date' => $post['published_at'] ?? null,
                    'url' => $post['url'],
                    'external' => true,
                ];
            })
        )->values();
    @endphp

    {{-- Daftar Berita (Grid 3 Kolom) --}}
    <section class="w-full bg-white py-16">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            @if ($all_news->isEmpty())
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 px-6 py-16 text-center text-sm text-stone-500">
                    Belum ada berita yang diterbitkan.
                </div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($all_news as $item)
                        <article class="flex flex-col rounded-3xl border border-stone-200 bg-white p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                            {{-- Gambar --}}
                            <div class="aspect-[16/10] w-full overflow-hidden rounded-2xl bg-hmi-soft">
                                @if (!empty($item['image']))
                                    <img src="{{ $item['image'] }}"
                                         alt="{{ $item['title'] }}"
                                         class="h-full w-full object-cover transition duration-300 hover:scale-105">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xs font-medium text-hmi/60">
                                        Tanpa Sampul
                                    </div>
                                @endif
                            </div>

                            {{-- Isi Kartu --}}
                            <div class="flex flex-1 flex-col px-2 pt-4 pb-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-block rounded-full border border-stone-200 px-3 py-0.5 text-[11px] font-semibold text-stone-700">
                                        {{ $item['label'] }}
                                    </span>
                                    @if (!empty($item['date']))
                                        <span class="text-[11px] text-stone-400">
                                            {{ $item['date'] }}
                                        </span>
                                    @endif
                                </div>

                                <h2 class="mt-3 line-clamp-2 text-base font-bold leading-snug text-hmi-ink">
                                    {{ $item['title'] }}
                                </h2>

                                @if (!empty($item['excerpt']))
                                    <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-stone-500 sm:text-sm">
                                        {{ $item['excerpt'] }}
                                    </p>
                                @endif

                                <div class="mt-auto pt-5">
                                    <a href="{{ $item['url'] }}"
                                       @if ($item['external']) target="_blank" rel="noopener noreferrer" @endif
                                       class="inline-flex items-center rounded-full border border-stone-300 bg-white px-4 py-1.5 text-xs font-semibold text-stone-800 transition hover:border-hmi-dark hover:bg-hmi-dark hover:text-white">
                                        {{ $item['external'] ? 'Baca Berita ↗' : 'Lihat Detail' }}
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination (untuk berita lokal dari database) --}}
                @if ($posts->hasPages())
                    <div class="mt-12">
                        {{ $posts->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
</x-layouts.public>
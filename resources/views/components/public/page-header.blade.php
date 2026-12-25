@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
])

<section class="border-b border-stone-200/80 bg-hmi-soft">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        @if ($eyebrow)
            <p class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-hmi ring-1 ring-hmi/20">
                {{ $eyebrow }}
            </p>
        @endif
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-hmi-ink sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-stone-600 sm:text-base">{{ $subtitle }}</p>
        @endif
    </div>
</section>
<x-layouts.public title="HMI Cabang Lamongan — Beranda">
    {{-- 1. HERO SECTION --}}
    <section class="relative w-full overflow-hidden bg-stone-900">
        <img src="{{ asset('images/hero-hmi.jpeg') }}"
             alt="Kader HMI Cabang Lamongan"
             class="h-[100vh] min-h-[760px] w-full object-cover object-center">

        {{-- Overlay Hijau Transparan Ringan + Gradasi Tipis di Kiri --}}
        <div class="absolute inset-0 bg-hmi-dark/25"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-hmi-dark/55 via-hmi-dark/20 to-transparent"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-hmi-dark/35 via-transparent to-hmi-dark/10"></div>

        {{-- Konten Utama (Rata Kiri) --}}
        <div class="absolute inset-0 flex flex-col justify-center px-6 pt-28 pb-12 sm:px-12 lg:px-16">
            <div class="mx-auto w-full max-w-7xl">
                <div class="max-w-2xl" style="transform: translateY(40px);">
@if (!empty($active_period))
    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold text-white">
        <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
        Periode Aktif: {{ $active_period->name }}
    </span>
@endif

                    <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Himpunan Mahasiswa Islam Cabang Lamongan.
                    </h1>

                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">
                        Wadah perkaderan, intelektual, dan gerakan mahasiswa untuk kemaslahatan umat dan bangsa di Kabupaten Lamongan.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                     
                        <a href="{{ route('berita.index') }}"
                           class="inline-flex items-center rounded-full border border-white/40 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20">
                            Berita Terbaru →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SEJARAH SINGKAT & STATISTIK (Full 1 Layar Desktop — Latar Putih + Motif Titik Hijau) --}}
    <section class="flex min-h-screen w-full flex-col justify-between bg-white bg-[radial-gradient(rgba(5,150,105,0.22)_1.5px,transparent_1.5px)] [background-size:28px_28px] text-hmi-dark">
        <div class="mx-auto flex w-full max-w-7xl flex-1 items-center px-6 py-16 sm:px-8 lg:px-12 lg:py-20">
            <div class="grid w-full items-center gap-12 lg:grid-cols-12">
                {{-- Foto Kiri (Diperbesar) --}}
                <div class="reveal reveal-left lg:col-span-7">
                    <div class="relative overflow-hidden rounded-3xl bg-stone-100 shadow-xl ring-1 ring-stone-200">
                        <img src="{{ asset('images/hero-hmi.jpeg') }}"
                             alt="Dokumentasi HMI Cabang Lamongan"
                             class="h-[420px] w-full object-cover object-center sm:h-[520px] lg:h-[560px]">
                        <div class="absolute inset-0 bg-gradient-to-t from-hmi-dark/40 via-transparent to-transparent"></div>
                        <div class="absolute bottom-5 left-5 rounded-full bg-hmi-dark px-4 py-2 text-xs font-bold text-white shadow-sm">
                            Sejarah & Perjalanan HMI
                        </div>
                    </div>
                </div>

                {{-- Teks Kanan --}}
                <div class="reveal reveal-right lg:col-span-5" style="transition-delay: 120ms">
                    <h2 class="mt-3 text-3xl font-extrabold leading-tight text-hmi-dark sm:text-4xl lg:text-5xl">
                        Sejarah HMI Cabang Lamongan
                    </h2>
                    <p class="mt-5 text-sm leading-7 text-stone-600 sm:text-base">
                        Himpunan Mahasiswa Islam Cabang Lamongan tumbuh sebagai wadah perkaderan, pengembangan intelektual,
                        dan pengabdian mahasiswa untuk kemaslahatan umat dan bangsa di Kabupaten Lamongan.
                    </p>
                    <p class="mt-3 text-sm leading-7 text-stone-600 sm:text-base">
                        Melalui komisariat dan jaringan kader, HMI terus menghidupkan tradisi keilmuan, kepemimpinan,
                        kewirausahaan, serta gerakan sosial yang berakar pada nilai-nilai Islam dan kemanusiaan.
                    </p>

                </div>
            </div>
        </div>

               {{-- Strip Statistik (Kotak Putih Sudut Tumpul) --}}
        <div class="reveal mx-auto w-full max-w-7xl px-6 pb-16 sm:px-8 lg:px-12" style="transition-delay: 120ms">
            <div class="rounded-3xl border border-stone-200 bg-white shadow-lg" style="padding: 56px 24px;">
                <div class="grid grid-cols-2 gap-y-8 text-center md:grid-cols-4 md:divide-x md:divide-stone-200">
                    <div class="px-4">
                        <p class="text-4xl font-extrabold tracking-tight text-hmi-dark sm:text-5xl">{{ $komisariat_count }}</p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-hmi">Total Komisariat</p>
                    </div>
                    <div class="px-4">
                        <p class="text-4xl font-extrabold tracking-tight text-hmi-dark sm:text-5xl">{{ $kader_count }}</p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-hmi">Total Kader Aktif</p>
                    </div>
                    <div class="px-4">
                        <p class="text-4xl font-extrabold tracking-tight text-hmi-dark sm:text-5xl">{{ $post_count }}</p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-hmi">Publikasi</p>
                    </div>
                    <div class="px-4">
                        <p class="text-4xl font-extrabold tracking-tight text-hmi-dark sm:text-5xl">{{ $document_count }}</p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-hmi">Dokumen Publik</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    {{-- 3. KUTIPAN TOKOH HMI --}}
    <section class="bg-hmi-dark py-20 text-white">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="reveal text-center">
                <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Kata Mereka tentang HMI</h2>
            </div>

            <div id="hmi-quote-slider" class="reveal reveal-zoom relative mt-10 overflow-hidden rounded-3xl border border-white/15 bg-white/[0.06] shadow-2xl" style="transition-delay: 100ms">
                <div class="quote-track flex transition-transform duration-500 ease-out">
                    {{-- Slide 1: Lafran Pane --}}
                    <article class="quote-slide flex min-w-full flex-col items-center justify-center px-10 py-14 text-center sm:px-20 sm:py-20">
                        <p class="mx-auto max-w-4xl text-2xl font-bold leading-relaxed sm:text-3xl lg:text-4xl">
                            “HMI adalah organisasi yang berorientasi pada pembentukan insan intelektual dan pengabdian kepada masyarakat.”
                        </p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <img src="{{ asset('images/lafran-pane.jpg') }}"
                                 alt="Lafran Pane"
                                 onerror="this.style.display='none'"
                                 class="h-20 w-20 rounded-full border-2 border-emerald-200/70 object-cover shadow-lg">
                            <div>
                                <p class="text-base font-bold text-white">Lafran Pane</p>
                                <p class="text-xs font-medium text-emerald-200">Pendiri HMI</p>
                            </div>
                        </div>
                    </article>

                    {{-- Slide 2: Nurcholish Madjid --}}
                    <article class="quote-slide flex min-w-full flex-col items-center justify-center px-10 py-14 text-center sm:px-20 sm:py-20">
                        <p class="mx-auto max-w-4xl text-2xl font-bold leading-relaxed sm:text-3xl lg:text-4xl">
                            “Nilai-nilai Islam harus menjadi dasar bagi kecerdasan dan pembaruan masyarakat.”
                        </p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <img src="{{ asset('images/nurcholish-madjid.jpeg') }}"
                                 alt="Nurcholish Madjid"
                                 onerror="this.style.display='none'"
                                 class="h-20 w-20 rounded-full border-2 border-emerald-200/70 object-cover shadow-lg">
                            <div>
                                <p class="text-base font-bold text-white">Nurcholish Madjid</p>
                            </div>
                        </div>
                    </article>

                    {{-- Slide 3: Syafii Maarif --}}
                    <article class="quote-slide flex min-w-full flex-col items-center justify-center px-10 py-14 text-center sm:px-20 sm:py-20">
                        <p class="mx-auto max-w-4xl text-2xl font-bold leading-relaxed sm:text-3xl lg:text-4xl">
                            “Pergerakan mahasiswa lahir dari keberanian berpikir kritis sekaligus bertanggung jawab kepada kemanusiaan.”
                        </p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <img src="{{ asset('images/syafii-maarif.jpeg') }}"
                                 alt="Syafii Maarif"
                                 onerror="this.style.display='none'"
                                 class="h-20 w-20 rounded-full border-2 border-emerald-200/70 object-cover shadow-lg">
                            <div>
                                <p class="text-base font-bold text-white">Syafii Maarif</p>
                                <p class="text-xs font-medium text-emerald-200">Tokoh Intelektual HMI</p>
                            </div>
                        </div>
                    </article>

                    {{-- Slide 4: Akbar Tandjung --}}
                    <article class="quote-slide flex min-w-full flex-col items-center justify-center px-10 py-14 text-center sm:px-20 sm:py-20">
                        <p class="mx-auto max-w-4xl text-2xl font-bold leading-relaxed sm:text-3xl lg:text-4xl">
                            “Kaderisasi adalah proses membangun kesadaran, karakter, dan kemampuan untuk mengabdi.”
                        </p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <img src="{{ asset('images/akbar-tandjung.jpeg') }}"
                                 alt="Akbar Tandjung"
                                 onerror="this.style.display='none'"
                                 class="h-20 w-20 rounded-full border-2 border-emerald-200/70 object-cover shadow-lg">
                            <div>
                                <p class="text-base font-bold text-white">Akbar Tandjung</p>
                                <p class="text-xs font-medium text-emerald-200">Alumni HMI</p>
                            </div>
                        </div>
                    </article>

                    {{-- Slide 5: Fahmi Idris --}}
                    <article class="quote-slide flex min-w-full flex-col items-center justify-center px-10 py-14 text-center sm:px-20 sm:py-20">
                        <p class="mx-auto max-w-4xl text-2xl font-bold leading-relaxed sm:text-3xl lg:text-4xl">
                            “Mahasiswa harus menjadi jembatan antara ilmu pengetahuan dan kepentingan rakyat.”
                        </p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <img src="{{ asset('images/fahmi-idris.jpg') }}"
                                 alt="Fahmi Idris"
                                 onerror="this.style.display='none'"
                                 class="h-20 w-20 rounded-full border-2 border-emerald-200/70 object-cover shadow-lg">
                            <div>
                                <p class="text-base font-bold text-white">Fahmi Idris</p>
                                <p class="text-xs font-medium text-emerald-200">Alumni HMI</p>
                            </div>
                        </div>
                    </article>
                </div>

                <button type="button" data-quote-prev aria-label="Kutipan sebelumnya"
                        class="absolute left-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-xl text-hmi-dark shadow-md transition hover:bg-emerald-50">‹</button>
                <button type="button" data-quote-next aria-label="Kutipan berikutnya"
                        class="absolute right-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-xl text-hmi-dark shadow-md transition hover:bg-emerald-50">›</button>
            </div>

            <div class="mt-6 flex justify-center gap-2" data-quote-dots>
                @for ($i = 0; $i < 5; $i++)
                    <button type="button" aria-label="Slide kutipan {{ $i + 1 }}"
                            class="h-2 rounded-full bg-white/30 transition-all {{ $i === 0 ? 'w-8 bg-white' : 'w-2' }}"
                            data-quote-dot="{{ $i }}"></button>
                @endfor
            </div>
        </div>

        <script>
            (() => {
                const slider = document.getElementById('hmi-quote-slider');
                if (!slider) return;

                const track = slider.querySelector('.quote-track');
                const dots = [...document.querySelectorAll('[data-quote-dot]')];
                let index = 0;

                const show = (nextIndex) => {
                    index = (nextIndex + 5) % 5;
                    track.style.transform = `translateX(-${index * 100}%)`;
                    dots.forEach((dot, dotIndex) => {
                        dot.className = dotIndex === index
                            ? 'h-2 w-8 rounded-full bg-white transition-all'
                            : 'h-2 w-2 rounded-full bg-white/30 transition-all';
                    });
                };

                slider.querySelector('[data-quote-prev]').addEventListener('click', () => show(index - 1));
                slider.querySelector('[data-quote-next]').addEventListener('click', () => show(index + 1));
                dots.forEach((dot) => dot.addEventListener('click', () => show(Number(dot.dataset.quoteDot))));

                let timer;
const autoPlay = () => {
    clearInterval(timer);
    timer = setInterval(() => show(index + 1), 6000);
};
const geser = (arah) => { show(index + arah); autoPlay(); };

// HP: geser dengan satu jari
let startX = 0, startY = 0;
slider.style.touchAction = 'pan-y';
slider.addEventListener('touchstart', (e) => {
    startX = e.touches[0].clientX;
    startY = e.touches[0].clientY;
}, { passive: true });
slider.addEventListener('touchend', (e) => {
    const dx = e.changedTouches[0].clientX - startX;
    const dy = e.changedTouches[0].clientY - startY;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) geser(dx < 0 ? 1 : -1);
});

// Laptop: geser dua jari di touchpad
let terkunci = false, jeda;
slider.addEventListener('wheel', (e) => {
    if (Math.abs(e.deltaX) <= Math.abs(e.deltaY)) return; // scroll atas-bawah tetap normal
    e.preventDefault(); // cegah browser kembali ke halaman sebelumnya
    clearTimeout(jeda);
    jeda = setTimeout(() => terkunci = false, 200);
    if (!terkunci && Math.abs(e.deltaX) > 20) {
        terkunci = true;
        geser(e.deltaX > 0 ? 1 : -1);
    }
}, { passive: false });

autoPlay();
            })();
        </script>
    </section>

    {{-- 4. DOKUMENTASI (Full-Width Masonry Grayscale -> Warna saat Hover, Menyatu BG Hijau) --}}
    <section class="w-full bg-hmi-dark pt-4">
        <div class="reveal mx-auto max-w-7xl px-6 pb-8 sm:px-8 lg:px-12">
            <h2 class="text-center text-2xl font-extrabold text-white sm:text-3xl">Galeri Kegiatan HMI</h2>
        </div>

        {{-- Grid Full-Width Rapat (Tanpa Rounded) --}}
        <div class="grid w-full grid-cols-1 gap-1.5 bg-hmi-dark sm:grid-cols-2 lg:grid-cols-4">
            {{-- Foto 1: Tinggi di Kiri (2 Baris) --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200 lg:row-span-2">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Kajian dan Kaderisasi HMI"
                     class="h-[320px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0 lg:h-full lg:min-h-[520px]">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Kajian & Kaderisasi
                </figcaption>
            </figure>

            {{-- Foto 2: Lebar di Tengah Atas (2 Kolom) --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200 lg:col-span-2" style="transition-delay: 80ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Pelatihan Kader HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Pelatihan Kader
                </figcaption>
            </figure>

            {{-- Foto 3: Kanan Atas --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200" style="transition-delay: 140ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Diskusi Intelektual HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Diskusi Intelektual
                </figcaption>
            </figure>

            {{-- Foto 4: Lebar di Tengah Bawah (2 Kolom) --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200 lg:col-span-2" style="transition-delay: 180ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Pengabdian Masyarakat HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Pengabdian Masyarakat
                </figcaption>
            </figure>

            {{-- Foto 5: Kanan Tengah --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200" style="transition-delay: 220ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Kegiatan Organisasi HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Kegiatan Organisasi
                </figcaption>
            </figure>

            {{-- Baris Bawah: 3 Foto Berjajar (Lebar + Sedang + Sedang) --}}
            <figure class="reveal group relative overflow-hidden bg-stone-200 lg:col-span-2" style="transition-delay: 100ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Rapat Kerja Cabang HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Rapat Kerja Cabang
                </figcaption>
            </figure>

            <figure class="reveal group relative overflow-hidden bg-stone-200" style="transition-delay: 160ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Forum Mahasiswa HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Forum Mahasiswa
                </figcaption>
            </figure>

            <figure class="reveal group relative overflow-hidden bg-stone-200" style="transition-delay: 220ms">
                <img src="{{ asset('images/hero-hmi.jpeg') }}"
                     alt="Dokumentasi Bersama HMI"
                     class="h-[260px] w-full object-cover grayscale transition-all duration-500 group-hover:scale-105 group-hover:grayscale-0">
                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent p-4 text-sm font-bold text-white opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                    Dokumentasi Bersama
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- 5. BERITA TERBARU (Gaya Editorial Clean + Slider + Motif Titik Hijau) --}}
    @php
        $all_news = collect($latest_posts)->map(function ($post) {
            return [
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'image' => $post->cover_image_path ? route('media.show', ['type' => 'post', 'id' => $post->id]) : null,
                'label' => $post->category->label(),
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
                    'url' => $post['url'],
                    'external' => true,
                ];
            })
        )->values();
    @endphp

    <section class="w-full bg-white bg-[radial-gradient(rgba(5,150,105,0.22)_1.5px,transparent_1.5px)] [background-size:28px_28px] py-20">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            {{-- Header: Judul + Tombol Pill di Tengah, Panah Navigasi di Kanan --}}
            <div class="reveal relative flex flex-col items-center text-center">
                <h2 class="text-3xl font-extrabold tracking-tight text-hmi-dark sm:text-4xl">
                    Berita Terkini
                </h2>
                <a href="{{ route('berita.index') }}"
                   class="mt-4 inline-flex items-center rounded-full border border-stone-300 bg-white px-5 py-2 text-xs font-bold text-stone-800 transition hover:border-hmi-dark hover:bg-hmi-dark hover:text-white">
                    Lihat Semua Berita
                </a>

                <div class="mt-6 flex items-center gap-2.5 sm:absolute sm:right-0 sm:bottom-0 sm:mt-0">
                    <button type="button" data-news-prev aria-label="Berita sebelumnya"
                            class="flex h-10 w-10 items-center justify-center rounded-full border border-stone-200 bg-white text-stone-700 transition hover:border-hmi-dark hover:text-hmi-dark disabled:opacity-40">
                        ←
                    </button>
                    <button type="button" data-news-next aria-label="Berita berikutnya"
                            class="flex h-10 w-10 items-center justify-center rounded-full border border-stone-200 bg-white text-stone-700 transition hover:border-hmi-dark hover:text-hmi-dark disabled:opacity-40">
                        →
                    </button>
                </div>
            </div>

            {{-- Konten Berita --}}
            @if ($all_news->isEmpty())
                <div class="reveal mt-8 rounded-2xl border border-stone-200 bg-stone-50/70 px-6 py-14 text-center text-sm text-stone-500">
                    Belum ada berita yang diterbitkan.
                </div>
            @else
                <div id="hmi-news-slider" class="reveal mt-10 overflow-x-auto scroll-smooth pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" style="transition-delay: 120ms">
                    <div class="flex gap-6">
                        @foreach ($all_news as $item)
                            <article class="flex w-[85%] shrink-0 flex-col rounded-3xl border border-stone-200 bg-white p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:w-[calc(50%-12px)] lg:w-[calc(33.333%-16px)]">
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
                                    <div>
                                        <span class="inline-block rounded-full border border-stone-200 px-3 py-0.5 text-[11px] font-semibold text-stone-700">
                                            {{ $item['label'] }}
                                        </span>
                                    </div>

                                    <h3 class="mt-3 line-clamp-2 text-base font-bold leading-snug text-hmi-ink">
                                        {{ $item['title'] }}
                                    </h3>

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
                </div>

                {{-- Indikator Dots --}}
                <div class="mt-6 flex items-center justify-center gap-2" data-news-dots>
                    @foreach ($all_news as $i => $item)
                        <span class="h-1.5 rounded-full transition-all {{ $i === 0 ? 'w-6 bg-hmi-dark' : 'w-1.5 bg-stone-300' }}"
                              data-news-dot="{{ $i }}"></span>
                    @endforeach
                </div>

                <script>
                    (() => {
                        const slider = document.getElementById('hmi-news-slider');
                        if (!slider) return;

                        const prevBtn = document.querySelector('[data-news-prev]');
                        const nextBtn = document.querySelector('[data-news-next]');
                        const dots = [...document.querySelectorAll('[data-news-dot]')];

                        const scrollStep = () => {
                            const card = slider.querySelector('article');
                            return card ? card.offsetWidth + 24 : 360;
                        };

                        const updateDots = () => {
                            const step = scrollStep();
                            const activeIndex = Math.round(slider.scrollLeft / step);
                            dots.forEach((dot, idx) => {
                                dot.className = idx === activeIndex
                                    ? 'h-1.5 w-6 rounded-full bg-hmi-dark transition-all'
                                    : 'h-1.5 w-1.5 rounded-full bg-stone-300 transition-all';
                            });
                        };

                        prevBtn?.addEventListener('click', () => {
                            slider.scrollBy({ left: -scrollStep(), behavior: 'smooth' });
                        });

                        nextBtn?.addEventListener('click', () => {
                            slider.scrollBy({ left: scrollStep(), behavior: 'smooth' });
                        });

                        slider.addEventListener('scroll', updateDots, { passive: true });
                    })();
                </script>
            @endif
        </div>
    </section>

    {{-- Animasi Scroll Reveal (Ringan, Tanpa Library Tambahan) --}}
    <style>
        .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity 0.75s cubic-bezier(0.22, 1, 0.36, 1),
                        transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        .reveal.reveal-left {
            transform: translateX(-32px);
        }
        .reveal.reveal-right {
            transform: translateX(32px);
        }
        .reveal.reveal-zoom {
            transform: scale(0.95);
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translate(0, 0) scale(1);
        }
    </style>

    <script>
        (() => {
            const elements = document.querySelectorAll('.reveal');
            if (!elements.length) return;

            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.12,
                rootMargin: '0px 0px -40px 0px',
            });

            elements.forEach((el) => observer.observe(el));
        })();
    </script>
</x-layouts.public>
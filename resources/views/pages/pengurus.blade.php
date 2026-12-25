<x-layouts.public title="Struktur Pengurus — HMI Cabang Lamongan">
{{-- Header --}}
<section class="bg-hmi-dark pt-32 pb-16 text-white">
    <div class="mx-auto max-w-5xl px-6 text-center sm:px-8">
        <h1 class="mt-3 text-4xl font-extrabold tracking-tight sm:text-5xl">Struktur Pengurus</h1>
        <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
            Susunan kepengurusan Himpunan Mahasiswa Islam Cabang Lamongan Periode {{ $active_period->name ?? '2025 – 2026' }}.
        </p>
    </div>
</section>

    {{-- Konten Utama (Latar Putih + Motif Titik Hijau) --}}
    <section class="bg-white bg-[radial-gradient(rgba(5,150,105,0.22)_1.5px,transparent_1.5px)] [background-size:28px_28px] py-20">
        <div class="mx-auto max-w-7xl space-y-16 px-6 sm:px-8 lg:px-12">

            {{-- 1. PENGURUS INTI (KSB: Ketua Umum, Sekretaris Umum, Bendahara Umum) --}}
            <div>
                <div class="mb-8 text-center">
                    <p class="text-xs font-bold uppercase tracking-widest text-hmi">Pimpinan Cabang</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-hmi-dark sm:text-3xl">Pengurus Inti (KSB)</h2>
                </div>

                @php
                    $inti = [
                        [
                            'nama' => 'Nama Ketua Umum',
                            'jabatan' => 'Ketua Umum',
                            'foto' => 'images/pengurus/ketum.jpg',
                            'ig' => '#',
                        ],
                        [
                            'nama' => 'Nama Sekretaris Umum',
                            'jabatan' => 'Sekretaris Umum',
                            'foto' => 'images/pengurus/sekum.jpg',
                            'ig' => '#',
                        ],
                        [
                            'nama' => 'Nama Bendahara Umum',
                            'jabatan' => 'Bendahara Umum',
                            'foto' => 'images/pengurus/bendum.jpg',
                            'ig' => '#',
                        ],
                    ];
                @endphp

                <div class="mx-auto grid max-w-5xl gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($inti as $item)
                        <article class="group flex flex-col items-center rounded-3xl border border-stone-200 bg-white p-6 text-center shadow-sm transition hover:-translate-y-1 hover:border-hmi/40 hover:shadow-md">
                            {{-- Foto / Fallback Logo --}}
                            <div class="relative h-44 w-full overflow-hidden rounded-2xl bg-hmi-soft">
                                <img src="{{ asset($item['foto']) }}"
                                     alt="{{ $item['nama'] }}"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                     class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-105">
                                <div class="hidden h-full w-full items-center justify-center bg-gradient-to-br from-hmi-dark to-hmi p-6">
                                    <img src="{{ asset('images/logo-hmi.png') }}"
                                         alt="Logo HMI"
                                         onerror="this.style.display='none'"
                                         class="h-20 w-20 rounded-full bg-white p-2 object-contain shadow">
                                </div>
                            </div>

                            <span class="mt-5 inline-block rounded-full bg-hmi-soft px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-hmi-dark">
                                {{ $item['jabatan'] }}
                            </span>
                            <h3 class="mt-2.5 text-lg font-extrabold text-hmi-ink">
                                {{ $item['nama'] }}
                            </h3>

                            {{-- Ikon Sosial Media --}}
                            <div class="mt-4 flex items-center gap-2.5">
                                <a href="{{ $item['ig'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
                                   class="flex h-8 w-8 items-center justify-center rounded-full border border-stone-200 text-stone-600 transition hover:border-hmi-dark hover:bg-hmi-dark hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- 2. KETUA BIDANG & DEPARTEMEN (Grid 4 Kolom) --}}
            <div>
                <div class="mb-8 text-center">
                    <p class="text-xs font-bold uppercase tracking-widest text-hmi">Jajaran Bidang</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-hmi-dark sm:text-3xl">Ketua Bidang Cabang</h2>
                </div>

                @php
                    $bidang = [
                        [
                            'nama' => 'Nama Kabid PA',
                            'jabatan' => 'Kabid Pembinaan Anggota (PA)',
                            'foto' => 'images/pengurus/kabid-pa.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid PTKP',
                            'jabatan' => 'Kabid Perguruan Tinggi, Kemahasiswaan & Pemuda',
                            'foto' => 'images/pengurus/kabid-ptkp.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid PPD',
                            'jabatan' => 'Kabid Partisipasi Pembangunan Daerah (PPD)',
                            'foto' => 'images/pengurus/kabid-ppd.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid KPP',
                            'jabatan' => 'Kabid Kewirausahaan & Pengembangan Profesi',
                            'foto' => 'images/pengurus/kabid-kpp.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid Infokom',
                            'jabatan' => 'Kabid Informasi & Komunikasi',
                            'foto' => 'images/pengurus/kabid-infokom.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid Pemberdayaan Ummat',
                            'jabatan' => 'Kabid Pemberdayaan Ummat',
                            'foto' => 'images/pengurus/kabid-pu.jpg',
                        ],
                        [
                            'nama' => 'Nama Kabid PPA',
                            'jabatan' => 'Kabid Pemberdayaan Perempuan (KOHATI)',
                            'foto' => 'images/pengurus/kabid-ppa.jpg',
                        ],
                        [
                            'nama' => 'Nama Koordinator BPL',
                            'jabatan' => 'Badan Pengelola Latihan (BPL)',
                            'foto' => 'images/pengurus/bpl.jpg',
                        ],
                    ];
                @endphp

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($bidang as $item)
                        <article class="group flex flex-col items-center rounded-2xl border border-stone-200 bg-white p-5 text-center shadow-sm transition hover:-translate-y-1 hover:border-hmi/40 hover:shadow-md">
                            <div class="relative h-36 w-full overflow-hidden rounded-xl bg-hmi-soft">
                                <img src="{{ asset($item['foto']) }}"
                                     alt="{{ $item['nama'] }}"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                     class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-105">
                                <div class="hidden h-full w-full items-center justify-center bg-gradient-to-br from-hmi-dark to-hmi p-4">
                                    <img src="{{ asset('images/logo-hmi.png') }}"
                                         alt="Logo HMI"
                                         onerror="this.style.display='none'"
                                         class="h-14 w-14 rounded-full bg-white p-1.5 object-contain shadow">
                                </div>
                            </div>

                            <h3 class="mt-4 text-base font-bold text-hmi-ink">
                                {{ $item['nama'] }}
                            </h3>
                            <p class="mt-1 text-xs leading-relaxed text-stone-500">
                                {{ $item['jabatan'] }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>

        </div>
    </section>
</x-layouts.public>
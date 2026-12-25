@props(['title' => 'HMI Komisariat', 'komisariat'])

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-stone-800 antialiased">

    {{-- Navbar Khusus Komisariat --}}
    <header class="fixed inset-x-0 top-0 z-50 bg-hmi-dark/90 backdrop-blur-md shadow-sm">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-6 sm:px-8 lg:px-12">
            {{-- Logo & Nama Komisariat --}}
            <a href="#beranda" class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo-hmi.png') }}"
                     alt="Logo {{ $komisariat['nama'] }}"
                     class="h-11 w-11 rounded-full bg-white p-1 object-contain shadow-sm">
                <div class="leading-tight">
                    <p class="text-base font-extrabold tracking-tight text-white">HMI Komisariat</p>
                    <p class="text-sm font-semibold text-emerald-200">{{ $komisariat['nama_pendek'] }}</p>
                </div>
            </a>

            {{-- Menu Navigasi (Scroll ke Section dalam 1 Halaman) --}}
            <nav class="hidden items-center gap-7 md:flex">
                <a href="#beranda"
                   class="text-[15px] font-semibold text-white transition hover:text-emerald-200">
                    Beranda
                </a>

                {{-- Dropdown Profil Komisariat --}}
                <div class="group relative">
                    <button type="button"
                            class="flex items-center gap-1.5 text-[15px] font-semibold text-white/90 transition hover:text-white">
                        <span>Profil</span>
                        <svg class="h-4 w-4 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="invisible absolute left-0 top-full z-50 mt-3 w-52 rounded-2xl border border-stone-100 bg-white p-2 opacity-0 shadow-xl transition-all duration-200 group-hover:visible group-hover:opacity-100">
                        <a href="#sejarah"
                           class="block rounded-xl px-4 py-2.5 text-[15px] font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                            Sejarah
                        </a>
                        <a href="#visi-misi"
                           class="block rounded-xl px-4 py-2.5 text-[15px] font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                            Visi & Misi
                        </a>
                        <a href="#pengurus"
                           class="block rounded-xl px-4 py-2.5 text-[15px] font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                            Struktur Pengurus
                        </a>
                    </div>
                </div>

                <a href="#kontak"
                   class="text-[15px] font-semibold text-white/90 transition hover:text-white">
                    Kontak
                </a>
            </nav>

            {{-- Tombol Kembali ke Web Cabang --}}
            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2 text-sm font-bold text-hmi-dark shadow-sm transition hover:bg-emerald-50">
                <span aria-hidden="true">←</span>
                <span>Web Cabang</span>
            </a>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer Khusus Komisariat --}}
    <footer class="bg-hmi-dark text-white">
        <div class="mx-auto max-w-7xl px-6 py-14 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
                {{-- Brand & Deskripsi --}}
                <div class="md:col-span-5">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo-hmi.png') }}"
                             alt="Logo {{ $komisariat['nama'] }}"
                             class="h-10 w-10 rounded-full bg-white p-1 object-contain">
                        <div class="leading-tight">
                            <p class="text-lg font-extrabold tracking-tight">HMI Komisariat {{ $komisariat['nama_pendek'] }}</p>
                            <p class="text-xs font-medium text-emerald-200">{{ $komisariat['kampus'] }}</p>
                        </div>
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/75">
                        Website resmi Himpunan Mahasiswa Islam {{ $komisariat['nama'] }}, Cabang Lamongan.
                    </p>
                </div>

                {{-- Navigasi Cepat --}}
                <div class="md:col-span-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-200">Navigasi</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                        <li><a href="#beranda" class="transition hover:text-white">Beranda</a></li>
                        <li><a href="#sejarah" class="transition hover:text-white">Sejarah</a></li>
                        <li><a href="#visi-misi" class="transition hover:text-white">Visi & Misi</a></li>
                        <li><a href="#pengurus" class="transition hover:text-white">Struktur Pengurus</a></li>
                        <li><a href="#kontak" class="transition hover:text-white">Kontak</a></li>
                    </ul>
                </div>

                {{-- Sekretariat --}}
                <div class="md:col-span-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-200">Sekretariat</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                        <li>{{ $komisariat['alamat'] }}</li>
                        <li>
                            <a href="mailto:{{ $komisariat['email'] }}" class="transition hover:text-white">
                                {{ $komisariat['email'] }}
                            </a>
                        </li>
                        <li>
                            <a href="https://wa.me/{{ $komisariat['wa'] }}" target="_blank" rel="noopener noreferrer" class="transition hover:text-white">
                                +{{ $komisariat['wa'] }}
                            </a>
                        </li>
                        <li class="pt-2">
                            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-emerald-200 transition hover:text-white hover:underline">
                                ← Kembali ke HMI Cabang Lamongan
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 border-t border-white/10 pt-6 text-center text-xs text-white/60 sm:text-left">
                © Copyright HMI {{ $komisariat['nama'] }} Cabang Lamongan {{ date('Y') }}. All rights reserved.
            </div>
        </div>
    </footer>
</body>
</html>
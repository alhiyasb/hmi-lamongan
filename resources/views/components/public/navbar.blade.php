<header id="main-navbar"
        class="fixed inset-x-0 top-0 z-50 border-b border-white/15 bg-transparent py-5 transition-all duration-300">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 sm:px-8 lg:px-12">
        {{-- Logo Gambar di Kiri --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3">
            <img src="{{ asset('images/logo-hmi.jpeg') }}"
                 alt="Logo HMI Cabang Lamongan"
                 class="h-10 w-10 rounded-full bg-white p-0.5 object-contain">
            <div class="leading-tight">
                <p class="text-sm font-extrabold tracking-tight text-white">HMI Cabang</p>
                <p class="text-xs font-medium text-emerald-200">Lamongan</p>
            </div>
        </a>

        {{-- Navigasi Desktop di Tengah / Kanan (Tetap Hijau-Putih) --}}
        <nav class="hidden items-center gap-6 text-sm font-semibold text-white/80 md:flex">
            <a href="{{ route('home') }}"
               class="py-2 transition-colors hover:text-white {{ request()->routeIs('home') ? 'text-white' : '' }}">
                Beranda
            </a>

            {{-- Dropdown Profil --}}
            <div class="group relative">
                <button type="button"
                        class="flex items-center gap-1 py-2 text-sm font-semibold transition-colors hover:text-white {{ request()->routeIs('sejarah', 'pengurus.index') ? 'text-white' : '' }}">
                    Profil
                    <svg class="h-4 w-4 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div class="invisible absolute left-1/2 top-full mt-2 w-52 -translate-x-1/2 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 text-left opacity-0 shadow-lg transition-all duration-150 group-hover:visible group-hover:opacity-100">

                    <a href="{{ route('visi-misi') }}" class="block px-4 py-2.5 text-sm text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
    Visi & Misi
</a>
                    <a href="{{ route('pengurus.index') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition-colors hover:text-hmi">
                        Struktur Pengurus
                    </a>
                </div>
            </div>

            {{-- Dropdown Komisariat --}}
            <div class="group relative">
                <button type="button"
                        class="flex items-center gap-1 py-2 text-sm font-semibold transition-colors hover:text-white {{ request()->routeIs('komisariat.show') ? 'text-white' : '' }}">
                    Komisariat
                    <svg class="h-4 w-4 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div class="invisible absolute left-1/2 top-full mt-2 w-60 -translate-x-1/2 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 text-left opacity-0 shadow-lg transition-all duration-150 group-hover:visible group-hover:opacity-100">
                    <a href="{{ route('komisariat.show', 'mbah-lamong') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition-colors hover:text-hmi">
                        Komisariat Mbah Lamong
                    </a>
                    <a href="{{ route('komisariat.show', 'agrobis') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition-colors hover:text-hmi">
                        Komisariat Agrobis
                    </a>
                    <a href="{{ route('komisariat.show', 'bilfath') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition-colors hover:text-hmi">
                        Komisariat Bilfath
                    </a>
                    <a href="{{ route('komisariat.show', 'unisda') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition-colors hover:text-hmi">
                        Komisariat Unisda
                    </a>
                </div>
            </div>

            <a href="{{ route('berita.index') }}"
               class="py-2 transition-colors hover:text-white {{ request()->routeIs('berita.*') ? 'text-white' : '' }}">
                Berita
            </a>


            <a href="{{ route('kontak') }}"
               class="py-2 transition-colors hover:text-white {{ request()->routeIs('kontak') ? 'text-white' : '' }}">
                Kontak
            </a>
        </nav>

        {{-- Tombol Admin di Kanan --}}
        <a href="/admin"
           class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white px-5 py-2 text-sm font-bold text-hmi-dark shadow-sm transition hover:bg-emerald-50">
            Admin
            <span aria-hidden="true">↗</span>
        </a>
    </div>
</header>

<script>
    (() => {
        const navbar = document.getElementById('main-navbar');
        if (!navbar) return;

        const updateNavbar = () => {
            if (window.scrollY > 40) {
                navbar.classList.remove('bg-transparent', 'py-5', 'border-white/15');
                navbar.classList.add('bg-hmi-dark/95', 'py-3.5', 'shadow-lg', 'backdrop-blur-md', 'border-white/10');
            } else {
                navbar.classList.add('bg-transparent', 'py-5', 'border-white/15');
                navbar.classList.remove('bg-hmi-dark/95', 'py-3.5', 'shadow-lg', 'backdrop-blur-md', 'border-white/10');
            }
        };

        window.addEventListener('scroll', updateNavbar, { passive: true });
        updateNavbar();
    })();
</script>
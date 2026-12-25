<header id="main-navbar"
        class="fixed inset-x-0 top-0 z-50 border-b border-white/15 bg-transparent py-4 transition-all duration-300 md:py-5">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 sm:px-8 lg:px-12">
        {{-- Logo Gambar di Kiri --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3">
            <img src="{{ asset('images/logo-hmi.jpeg') }}"
                 alt="Logo HMI Cabang Lamongan"
                 class="h-9 w-9 rounded-full bg-white p-0.5 object-contain sm:h-10 sm:w-10">
            <div class="leading-tight">
                <p class="text-sm font-extrabold tracking-tight text-white">HMI Cabang</p>
                <p class="text-xs font-medium text-emerald-200">Lamongan</p>
            </div>
        </a>

        {{-- Navigasi Desktop --}}
        <nav class="hidden items-center gap-6 text-sm font-semibold text-white/80 md:flex">
            <a href="{{ route('home') }}"
               class="py-2 transition-colors hover:text-white {{ request()->routeIs('home') ? 'text-white' : '' }}">
                Beranda
            </a>

            {{-- Dropdown Profil --}}
            <div class="group relative">
                <button type="button"
                        class="flex items-center gap-1 py-2 text-sm font-semibold transition-colors hover:text-white {{ request()->routeIs('visi-misi', 'pengurus.index') ? 'text-white' : '' }}">
                    Profil
                    <svg class="h-4 w-4 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div class="invisible absolute left-1/2 top-full mt-2 w-52 -translate-x-1/2 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 text-left opacity-0 shadow-lg transition-all duration-150 group-hover:visible group-hover:opacity-100">
                    <a href="{{ route('visi-misi') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                        Visi & Misi
                    </a>
                    <a href="{{ route('pengurus.index') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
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
                    <a href="{{ route('komisariat.show', 'mbah-lamong') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                        Komisariat Mbah Lamong
                    </a>
                    <a href="{{ route('komisariat.show', 'agrobis') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                        Komisariat Agrobis
                    </a>
                    <a href="{{ route('komisariat.show', 'bilfath') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
                        Komisariat Bilfath
                    </a>
                    <a href="{{ route('komisariat.show', 'unisda') }}" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-hmi-soft hover:text-hmi-dark">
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

        {{-- Aksi Kanan (Tombol Admin + Hamburger Mobile) --}}
        <div class="flex items-center gap-2.5">
            <a href="/admin"
               class="hidden shrink-0 items-center gap-1.5 rounded-full bg-white px-5 py-2 text-sm font-bold text-hmi-dark shadow-sm transition hover:bg-emerald-50 md:inline-flex">
                Admin
                <span aria-hidden="true">↗</span>
            </a>

            {{-- Tombol Hamburger Mobile --}}
            <button type="button"
                    id="mobile-menu-button"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 md:hidden">
                {{-- Icon Bars --}}
                <svg id="icon-open" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                {{-- Icon Close (X) --}}
                <svg id="icon-close" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Menu Dropdown Mobile --}}
    <div id="mobile-menu"
         class="hidden border-t border-white/10 bg-hmi-dark/95 backdrop-blur-md md:hidden">
        <div class="mx-auto max-w-7xl space-y-1 px-4 py-4 sm:px-8">
            <a href="{{ route('home') }}"
               class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('home') ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                Beranda
            </a>

            {{-- Accordion Profil Mobile --}}
            <div>
                <button type="button"
                        data-accordion-toggle="mobile-profil"
                        class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold text-white/85 transition hover:bg-white/10 hover:text-white">
                    <span>Profil</span>
                    <svg class="h-4 w-4 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div id="mobile-profil" class="hidden space-y-1 pl-4 pt-1">
                    <a href="{{ route('visi-misi') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Visi & Misi
                    </a>
                    <a href="{{ route('pengurus.index') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Struktur Pengurus
                    </a>
                </div>
            </div>

            {{-- Accordion Komisariat Mobile --}}
            <div>
                <button type="button"
                        data-accordion-toggle="mobile-komisariat"
                        class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold text-white/85 transition hover:bg-white/10 hover:text-white">
                    <span>Komisariat</span>
                    <svg class="h-4 w-4 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div id="mobile-komisariat" class="hidden space-y-1 pl-4 pt-1">
                    <a href="{{ route('komisariat.show', 'mbah-lamong') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Komisariat Mbah Lamong
                    </a>
                    <a href="{{ route('komisariat.show', 'agrobis') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Komisariat Agrobis
                    </a>
                    <a href="{{ route('komisariat.show', 'bilfath') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Komisariat Bilfath
                    </a>
                    <a href="{{ route('komisariat.show', 'unisda') }}" class="block rounded-lg px-3.5 py-2 text-sm text-emerald-100/90 hover:bg-white/10 hover:text-white">
                        Komisariat Unisda
                    </a>
                </div>
            </div>

            <a href="{{ route('berita.index') }}"
               class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('berita.*') ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                Berita
            </a>

            <a href="{{ route('kontak') }}"
               class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('kontak') ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                Kontak
            </a>

            <div class="pt-3">
                <a href="/admin"
                   class="flex w-full items-center justify-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-hmi-dark shadow-sm transition hover:bg-emerald-50">
                    Panel Admin
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </div>
</header>

<script>
    (() => {
        const navbar = document.getElementById('main-navbar');
        const menuBtn = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const iconOpen = document.getElementById('icon-open');
        const iconClose = document.getElementById('icon-close');

        if (!navbar) return;

        let isMenuOpen = false;

        const updateNavbar = () => {
            if (window.scrollY > 40 || isMenuOpen) {
                navbar.classList.remove('bg-transparent', 'py-4', 'md:py-5', 'border-white/15');
                navbar.classList.add('bg-hmi-dark/95', 'py-3.5', 'shadow-lg', 'backdrop-blur-md', 'border-white/10');
            } else {
                navbar.classList.add('bg-transparent', 'py-4', 'md:py-5', 'border-white/15');
                navbar.classList.remove('bg-hmi-dark/95', 'py-3.5', 'shadow-lg', 'backdrop-blur-md', 'border-white/10');
            }
        };

        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                isMenuOpen = !isMenuOpen;
                mobileMenu.classList.toggle('hidden', !isMenuOpen);
                iconOpen.classList.toggle('hidden', isMenuOpen);
                iconClose.classList.toggle('hidden', !isMenuOpen);
                menuBtn.setAttribute('aria-expanded', String(isMenuOpen));
                updateNavbar();
            });
        }

        document.querySelectorAll('[data-accordion-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-accordion-toggle');
                const panel = document.getElementById(targetId);
                const arrow = btn.querySelector('svg');
                if (!panel) return;
                panel.classList.toggle('hidden');
                if (arrow) arrow.classList.toggle('rotate-180');
            });
        });

        window.addEventListener('scroll', updateNavbar, { passive: true });
        updateNavbar();
    })();
</script>
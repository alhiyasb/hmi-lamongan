```blade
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

    <style>
        .glass-nav {
            position: relative;
            isolation: isolate;
        }

        .glass-indicator {
            position: absolute;
            top: 50%;
            left: 0;
            height: 42px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.17);
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08),
                inset 0 1px 1px rgba(255, 255, 255, 0.15);
            transform: translateY(-50%);
            opacity: 0;
            pointer-events: none;
            transition:
                left 0.3s cubic-bezier(.2,.8,.2,1),
                width 0.3s cubic-bezier(.2,.8,.2,1),
                opacity 0.2s ease;
            z-index: -1;
        }

        .glass-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 17px;
            border-radius: 999px;
            color: rgba(255,255,255,.85);
            transition: color .25s ease;
            white-space: nowrap;
        }

        .glass-link:hover,
        .glass-link.active {
            color: #fff;
        }

        .glass-link:focus-visible {
            outline: 2px solid rgba(255,255,255,.8);
            outline-offset: 3px;
        }

        .glass-dropdown {
            opacity: 0;
            visibility: hidden;
            transform: translateY(8px);
            transition: all .2s ease;
        }

        .glass-profile:hover .glass-dropdown,
        .glass-profile:focus-within .glass-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        @media (max-width: 767px) {
            .glass-indicator {
                display: none;
            }

            .glass-link {
                width: 100%;
                justify-content: flex-start;
                padding: 0 16px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .glass-indicator,
            .glass-link {
                transition: none;
            }
        }
    </style>
</head>

<body class="bg-white font-sans text-stone-800 antialiased">

    {{-- Navbar Khusus Komisariat --}}
    <header id="komisariat-navbar"
        class="fixed inset-x-0 top-0 z-50 bg-hmi-dark/90 shadow-sm backdrop-blur-md transition-all duration-300">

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

            {{-- Menu Desktop --}}
            <nav id="glass-nav" class="glass-nav hidden items-center gap-1 md:flex">
                <span id="glass-indicator" class="glass-indicator"></span>

                <a href="#beranda" class="glass-link active" data-glass-link>
                    Beranda
                </a>

                {{-- Dropdown Profil --}}
                <div class="glass-profile relative">
                    <button type="button"
                        class="glass-link"
                        data-glass-link
                        aria-haspopup="true">

                        <span>Profil</span>

                        <svg class="ml-1.5 h-4 w-4 transition-transform duration-300 group-hover:rotate-180"
                             fill="none" stroke="currentColor" stroke-width="2"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <div class="glass-dropdown absolute left-0 top-full z-50 mt-3 w-52 rounded-2xl border border-stone-100 bg-white p-2 shadow-xl">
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

                <a href="#kontak" class="glass-link" data-glass-link>
                    Kontak
                </a>
            </nav>

            {{-- Tombol Web Cabang --}}
            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2 text-sm font-bold text-hmi-dark shadow-sm transition hover:bg-emerald-50 hover:shadow-lg">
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

                <div class="md:col-span-5">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo-hmi.png') }}"
                             alt="Logo {{ $komisariat['nama'] }}"
                             class="h-10 w-10 rounded-full bg-white p-1 object-contain">

                        <div class="leading-tight">
                            <p class="text-lg font-extrabold tracking-tight">
                                HMI Komisariat {{ $komisariat['nama_pendek'] }}
                            </p>
                            <p class="text-xs font-medium text-emerald-200">
                                {{ $komisariat['kampus'] }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/75">
                        Website resmi Himpunan Mahasiswa Islam {{ $komisariat['nama'] }}, Cabang Lamongan.
                    </p>
                </div>

                <div class="md:col-span-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-200">
                        Navigasi
                    </h3>

                    <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                        <li><a href="#beranda" class="transition hover:text-white">Beranda</a></li>
                        <li><a href="#sejarah" class="transition hover:text-white">Sejarah</a></li>
                        <li><a href="#visi-misi" class="transition hover:text-white">Visi & Misi</a></li>
                        <li><a href="#pengurus" class="transition hover:text-white">Struktur Pengurus</a></li>
                        <li><a href="#kontak" class="transition hover:text-white">Kontak</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-200">
                        Sekretariat
                    </h3>

                    <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                        <li>{{ $komisariat['alamat'] }}</li>

                        <li>
                            <a href="mailto:{{ $komisariat['email'] }}" class="transition hover:text-white">
                                {{ $komisariat['email'] }}
                            </a>
                        </li>

                        <li>
                            <a href="https://wa.me/{{ $komisariat['wa'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="transition hover:text-white">
                                +{{ $komisariat['wa'] }}
                            </a>
                        </li>

                        <li class="pt-2">
                            <a href="{{ route('home') }}"
                               class="inline-flex items-center gap-1 text-emerald-200 transition hover:text-white hover:underline">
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

    {{-- JavaScript Glass Navigation --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const nav = document.getElementById('glass-nav');
            const indicator = document.getElementById('glass-indicator');

            if (!nav || !indicator) return;

            const links = nav.querySelectorAll('[data-glass-link]');
            let activeLink = nav.querySelector('.glass-link.active');

            function moveIndicator(element) {
                if (!element || window.innerWidth < 768) return;

                const navRect = nav.getBoundingClientRect();
                const linkRect = element.getBoundingClientRect();

                indicator.style.left = (linkRect.left - navRect.left) + 'px';
                indicator.style.width = linkRect.width + 'px';
                indicator.style.opacity = '1';
            }

            links.forEach(function (link) {
                link.addEventListener('mouseenter', function () {
                    moveIndicator(link);
                });

                link.addEventListener('focus', function () {
                    moveIndicator(link);
                });

                link.addEventListener('click', function () {
                    links.forEach(item => item.classList.remove('active'));
                    link.classList.add('active');
                    activeLink = link;
                    moveIndicator(link);
                });
            });

            nav.addEventListener('mouseleave', function () {
                moveIndicator(activeLink);
            });

            window.addEventListener('resize', function () {
                moveIndicator(activeLink);
            });

            moveIndicator(activeLink);

            // Navbar berubah sedikit ketika halaman digulir
            const navbar = document.getElementById('komisariat-navbar');

            window.addEventListener('scroll', function () {
                if (window.scrollY > 30) {
                    navbar.classList.add('shadow-lg');
                    navbar.classList.remove('shadow-sm');
                } else {
                    navbar.classList.remove('shadow-lg');
                    navbar.classList.add('shadow-sm');
                }
            });
        });
    </script>

</body>
</html>
```
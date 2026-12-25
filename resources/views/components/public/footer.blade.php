<footer class="bg-hmi-dark text-white">
    <div class="mx-auto max-w-7xl px-6 pt-16 pb-10 sm:px-8 lg:px-12">
        <div class="grid gap-10 pb-12 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Kolom Kiri: Logo + Deskripsi + Ikon Sosmed --}}
            <div class="lg:col-span-5">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-hmi.png') }}"
                         alt="Logo HMI Cabang Lamongan"
                         onerror="this.style.display='none'"
                         class="h-12 w-12 rounded-full bg-white p-1 object-contain">
                    <div class="leading-tight">
                        <p class="text-xl font-extrabold tracking-tight text-white">HMI Cabang</p>
                        <p class="text-xl font-extrabold tracking-tight text-white">Lamongan</p>
                    </div>
                </div>

                <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/85">
                    Website Resmi Himpunan Mahasiswa Islam Cabang Lamongan.
                </p>

                {{-- 3 Ikon Media Sosial Bulat Putih --}}
                <div class="mt-6 flex items-center gap-3">
                    <a href="#" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
                       class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-hmi-dark transition hover:bg-emerald-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </a>
                    <a href="#" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                       class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-hmi-dark transition hover:bg-emerald-100">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"></path>
                        </svg>
                    </a>
                    <a href="#" target="_blank" rel="noopener noreferrer" aria-label="YouTube"
                       class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-hmi-dark transition hover:bg-emerald-100">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"></path>
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Kolom 2: Useful Link --}}
            <div class="lg:col-span-2">
                <p class="text-sm font-bold text-white">Useful Link</p>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li><a href="{{ route('sejarah') }}" class="transition hover:text-white">Sejarah</a></li>
                    <li><a href="{{ route('pengurus.index') ?? '#' }}" class="transition hover:text-white">Struktur Pengurus</a></li>
                </ul>
            </div>

            {{-- Kolom 3: Info --}}
            <div class="lg:col-span-2">
                <p class="text-sm font-bold text-white">Info</p>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li><a href="{{ route('berita.index') }}" class="transition hover:text-white">Berita</a></li>
                    <li><a href="{{ route('kontak') }}" class="transition hover:text-white">Kontak</a></li>
                    <li><a href="{{ url('/admin') }}" class="transition hover:text-white">Login Admin</a></li>
                </ul>
            </div>

            {{-- Kolom 4: Kontak / Keterangan Singkat --}}
            <div class="lg:col-span-3">
                <p class="text-sm font-bold text-white">Sekretariat</p>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li>Kabupaten Lamongan, Jawa Timur</li>
                    <li>hmicablamongan@gmail.com</li>
                    <li>(0322) 000 000</li>
                </ul>
            </div>
        </div>

        {{-- Garis Pemisah Tipis + Copyright --}}
        <div class="border-t border-white/15 pt-6 text-xs text-white/75">
            <p>© Copyright HMI Cabang Lamongan {{ date('Y') }}. All rights reserved. Dikelola oleh Bidang Informasi dan Komunikasi.</p>
        </div>
    </div>
</footer>
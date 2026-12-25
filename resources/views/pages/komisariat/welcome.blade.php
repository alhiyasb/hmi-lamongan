<x-layouts.komisariat :title="$komisariat['nama'] . ' — HMI Cabang Lamongan'" :komisariat="$komisariat">

    {{-- 1. HERO FULL-BLEED (Rata Kiri Seperti Beranda Cabang) --}}
    <section id="beranda" class="relative min-h-[90vh] w-full overflow-hidden bg-hmi-dark">
        {{-- Foto Latar (Ganti path foto sesuai komisariat jika ada) --}}
        <img src="{{ asset('images/hero-hmi.jpg') }}"
             alt="HMI {{ $komisariat['nama'] }}"
             class="absolute inset-0 h-full w-full object-cover object-center opacity-70">
        <div class="absolute inset-0 bg-gradient-to-r from-hmi-dark/90 via-hmi-dark/65 to-hmi-dark/30"></div>

        {{-- Konten Rata Kiri --}}
        <div class="relative z-10 flex min-h-[90vh] flex-col justify-center px-6 pt-28 pb-16 sm:px-8 lg:px-12">
            <div class="mx-auto w-full max-w-7xl">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        {{ $komisariat['kampus'] }}
                    </span>

                    <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Himpunan Mahasiswa<br>
                        Islam {{ $komisariat['nama'] }}.
                    </h1>

                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">
                        {{ $komisariat['deskripsi'] }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#sejarah"
                           class="inline-flex items-center rounded-full bg-hmi px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-emerald-500">
                            Profil Komisariat
                        </a>
                        <a href="#kontak"
                           class="inline-flex items-center rounded-full border border-white/40 bg-white/10 px-6 py-3 text-sm font-bold text-white backdrop-blur-sm transition hover:bg-white/20">
                            Hubungi Kami →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Latar Titik Hijau Halus untuk Semua Section Berikutnya --}}
    <div class="bg-white bg-[radial-gradient(rgba(5,150,105,0.20)_1.5px,transparent_1.5px)] [background-size:28px_28px]">

        {{-- 2. SEJARAH (2 Kolom: Foto Kiri, Teks Kanan) --}}
        <section id="sejarah" class="mx-auto max-w-7xl px-6 py-20 sm:px-8 lg:px-12 scroll-mt-20">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-14">
                {{-- Foto Kiri --}}
                <div class="relative lg:col-span-6">
                    <div class="overflow-hidden rounded-3xl shadow-xl">
                        <img src="{{ asset('images/hero-hmi.jpg') }}"
                             alt="Sejarah {{ $komisariat['nama'] }}"
                             class="aspect-[4/3] w-full object-cover">
                    </div>
                    <span class="absolute bottom-4 left-4 rounded-full bg-hmi-dark/90 px-4 py-1.5 text-xs font-bold text-white shadow-md backdrop-blur-sm">
                        Sejarah & Perjalanan
                    </span>
                </div>

                {{-- Teks Kanan --}}
                <div class="lg:col-span-6">
                    <h2 class="text-3xl font-extrabold leading-tight tracking-tight text-hmi-dark sm:text-4xl">
                        Sejarah HMI<br>
                        {{ $komisariat['nama'] }}
                    </h2>
                    <p class="mt-5 text-sm leading-7 text-stone-600 sm:text-base">
                        {{ $komisariat['sejarah'] }}
                    </p>
                </div>
            </div>
        </section>

        {{-- 3. VISI & MISI (Kartu Putih Bertumpuk Seperti Halaman Cabang) --}}
        <section id="visi-misi" class="mx-auto max-w-4xl px-6 py-16 sm:px-8 scroll-mt-20">
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-hmi">Arah Gerak & Tujuan</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-hmi-dark sm:text-4xl">Visi & Misi</h2>
            </div>

            <div class="mt-10 space-y-6">
                {{-- Kartu Visi --}}
                <div class="rounded-3xl border border-stone-200 bg-white p-8 shadow-sm sm:p-10">
                    <p class="text-xs font-bold uppercase tracking-widest text-hmi">Visi / Tujuan HMI</p>
                    <blockquote class="mt-4 text-xl font-bold leading-snug text-hmi-dark sm:text-2xl">
                        “{{ $komisariat['visi'] }}”
                    </blockquote>
                    <p class="mt-3 text-xs font-medium text-stone-400">— Pasal 4 Anggaran Dasar HMI</p>
                </div>

                {{-- Kartu Misi --}}
                <div class="rounded-3xl border border-stone-200 bg-white p-8 shadow-sm sm:p-10">
                    <p class="text-xs font-bold uppercase tracking-widest text-hmi">Misi {{ $komisariat['nama'] }}</p>
                    <ol class="mt-5 space-y-4">
                        @foreach ($komisariat['misi'] as $index => $item)
                            <li class="flex items-start gap-3.5 text-sm leading-relaxed text-stone-700 sm:text-base">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-xs font-bold text-white">
                                    {{ $index + 1 }}
                                </span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        {{-- 4. STRUKTUR PENGURUS (KSB — Kartu Hijau Gradasi Seperti Cabang) --}}
        <section id="pengurus" class="mx-auto max-w-6xl px-6 py-16 sm:px-8 scroll-mt-20">
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-hmi">Pimpinan Komisariat</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-hmi-dark sm:text-4xl">Pengurus Inti (KSB)</h2>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-3">
                @php
                    $ksb = [
                        ['jabatan' => 'Ketua Umum', 'nama' => 'Nama Ketua Umum'],
                        ['jabatan' => 'Sekretaris Umum', 'nama' => 'Nama Sekretaris Umum'],
                        ['jabatan' => 'Bendahara Umum', 'nama' => 'Nama Bendahara Umum'],
                    ];
                @endphp

                @foreach ($ksb as $p)
                    <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white p-5 text-center shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <div class="aspect-[4/3] w-full rounded-2xl bg-gradient-to-br from-emerald-500 via-hmi to-hmi-dark"></div>
                        <p class="mt-5 text-[11px] font-bold uppercase tracking-widest text-hmi">{{ $p['jabatan'] }}</p>
                        <h3 class="mt-1 text-base font-extrabold text-hmi-dark">{{ $p['nama'] }}</h3>
                        <p class="mt-1 text-xs text-stone-400">{{ $komisariat['nama_pendek'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 5. KONTAK (2 Kolom Floating Card Seperti Halaman Kontak Cabang) --}}
        <section id="kontak" class="mx-auto max-w-6xl px-6 pt-16 pb-24 sm:px-8 scroll-mt-20">
            <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xl">
                <div class="grid grid-cols-1 lg:grid-cols-12">

                    {{-- Kolom Kiri: Info Kontak --}}
                    <div class="border-b border-stone-100 p-8 sm:p-10 lg:col-span-5 lg:border-b-0 lg:border-r">
                        <h2 class="text-2xl font-extrabold text-hmi-dark">Informasi Kontak</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-600">
                            Hubungi {{ $komisariat['nama'] }} melalui kanal resmi berikut.
                        </p>

                        <div class="mt-8 space-y-6">
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"></path>
                                        <circle cx="12" cy="11" r="2.5"></circle>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">Sekretariat</h3>
                                    <p class="mt-1 text-sm text-stone-600">{{ $komisariat['alamat'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">Email</h3>
                                    <a href="mailto:{{ $komisariat['email'] }}" class="mt-1 block text-sm text-stone-600 hover:text-hmi-dark">
                                        {{ $komisariat['email'] }}
                                    </a>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-1.257.628a11.042 11.042 0 005.516 5.516l.628-1.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">WhatsApp</h3>
                                    <a href="https://wa.me/{{ $komisariat['wa'] }}" target="_blank" rel="noopener noreferrer" class="mt-1 block text-sm text-stone-600 hover:text-hmi-dark">
                                        +{{ $komisariat['wa'] }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Form Kirim Pesan --}}
                    <div class="p-8 sm:p-10 lg:col-span-7">
                        <h2 class="text-2xl font-extrabold text-hmi-dark">Kirim Pesan</h2>
                        <form action="#" method="POST" class="mt-6 space-y-5">
                            @csrf
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-semibold text-stone-700">Nama Lengkap</label>
                                    <input type="text" placeholder="Masukkan nama"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-stone-700">Asal / Instansi</label>
                                    <input type="text" placeholder="Opsional"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-semibold text-stone-700">No. WhatsApp</label>
                                    <input type="text" placeholder="08xxxxxxxxxx"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-stone-700">Email</label>
                                    <input type="email" placeholder="nama@email.com"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-stone-700">Pesan</label>
                                <textarea rows="4" placeholder="Tulis pesan Anda di sini..."
                                          class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20"></textarea>
                            </div>

                            <button type="submit"
                                    class="w-full rounded-full bg-hmi-dark px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-hmi">
                                Kirim Pesan
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </section>

    </div>
</x-layouts.komisariat>
<x-layouts.public title="Sejarah — HMI Cabang Lamongan">
    {{-- Header --}}
    <section class="bg-hmi-dark pt-32 pb-16 text-white">
        <div class="mx-auto max-w-5xl px-6 text-center sm:px-8">
            <h1 class="mt-3 text-4xl font-extrabold tracking-tight sm:text-5xl">
                Sejarah HMI Cabang Lamongan
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                Jejak perkaderan, dinamika intelektual, dan pengabdian Himpunan Mahasiswa Islam dari masa ke masa.
            </p>
        </div>
    </section>

 {{-- Konten Utama (Latar Putih + Motif Titik Hijau) --}}
<section class="bg-white bg-[radial-gradient(rgba(5,150,105,0.22)_1.5px,transparent_1.5px)] [background-size:28px_28px] py-16">
    <div class="w-full space-y-12 px-6 sm:px-10 lg:px-16">

        {{-- Foto Utama & Narasi Pembuka (Gambar Kiri, Teks Kanan - Full Desktop) --}}
        <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
            <div class="grid grid-cols-1 items-stretch lg:grid-cols-12">
                {{-- Kiri: Foto --}}
                <div class="relative min-h-[280px] overflow-hidden bg-stone-100 lg:col-span-5 lg:min-h-[420px]">
                    <img src="{{ asset('images/hero-hmi.jpeg') }}"
                         alt="Sejarah HMI Cabang Lamongan"
                         class="h-full w-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-t from-hmi-dark/30 via-transparent to-transparent"></div>
                </div>

                {{-- Kanan: Teks --}}
                <div class="flex flex-col justify-center p-8 sm:p-12 lg:col-span-7">
                    <h2 class="mt-2 text-2xl font-extrabold text-hmi-dark sm:text-3xl lg:text-4xl">
                        Berakar dari Semangat Keislaman & Keindonesiaan
                    </h2>
                    <div class="mt-6 space-y-4 text-sm leading-8 text-stone-700 sm:text-base">
                        <p>
                            Himpunan Mahasiswa Islam (HMI) lahir di Yogyakarta pada 5 Februari 1947 (14 Rabiul Awal 1366 H) atas prakarsa Lafran Pane beserta para mahasiswa Sekolah Tinggi Islam (STI). Kelahirannya didorong oleh semangat untuk mempertahankan kemerdekaan Republik Indonesia serta mempertinggi derajat rakyat dengan tetap berpegang pada ajaran Islam.
                        </p>
                        <p>
                            Semangat inilah yang kemudian tumbuh dan mengakar di Kabupaten Lamongan melalui HMI Cabang Lamongan. Sebagai wadah perkaderan mahasiswa, HMI hadir menjembatani tradisi keilmuan kampus dengan realitas sosial masyarakat melalui diskusi, pelatihan kader, dan gerakan pengabdian.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section Linimasa & Kutipan Penutup di bawahnya juga otomatis ikut melebar penuh --}}

            {{-- Kutipan Penutup + Akses ke Visi & Misi --}}
            <div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-hmi-dark p-8 text-center text-white shadow-md sm:flex-row sm:p-10 sm:text-left">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-200">Yakin Usaha Sampai</p>
                    <p class="mt-2 text-lg font-bold leading-snug sm:text-xl">
                        Kenali arah gerak dan tujuan perjuangan HMI Cabang Lamongan.
                    </p>
                </div>
                <a href="{{ route('visi-misi') }}"
                   class="shrink-0 inline-flex items-center rounded-full bg-white px-6 py-3 text-sm font-bold text-hmi-dark transition hover:bg-emerald-50">
                    Lihat Visi & Misi →
                </a>
            </div>

        </div>
    </section>
</x-layouts.public>
<x-layouts.public title="Kontak — HMI Cabang Lamongan">
    {{-- Header --}}
    <section class="bg-hmi-dark pt-32 pb-16 text-white">
        <div class="mx-auto max-w-5xl px-6 text-center sm:px-8">
            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Hubungi Kami</h1>
            <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                Sampaikan pertanyaan, aspirasi, undangan kegiatan, atau kerja sama kepada HMI Cabang Lamongan.
            </p>
        </div>
    </section>

    {{-- Card Utama --}}
    <section class="relative bg-white bg-[radial-gradient(rgba(5,150,105,0.22)_1.5px,transparent_1.5px)] [background-size:28px_28px] py-16">
        <div class="mx-auto max-w-6xl px-6 sm:px-8">
            <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xl">
                <div class="grid grid-cols-1 lg:grid-cols-12">

                    {{-- Kolom Kiri: Info Kontak & Sosmed --}}
                    <div class="border-b border-stone-100 p-8 sm:p-10 lg:col-span-5 lg:border-b-0 lg:border-r">
                        <h2 class="text-2xl font-extrabold text-hmi-dark">Informasi Kontak</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone-600">
                            Silakan hubungi kami melalui kanal resmi di bawah ini atau kunjungi sekretariat kami.
                        </p>

                        <div class="mt-8 space-y-6">
                            {{-- Alamat --}}
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"></path>
                                        <circle cx="12" cy="11" r="2.5"></circle>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">Sekretariat</h3>
                                    <a href="https://maps.app.goo.gl/NgEQEZaXTLWetkte9" target="_blank" rel="noopener noreferrer"
                                       class="mt-1 inline-block text-sm leading-relaxed text-stone-600 transition hover:text-hmi-dark hover:underline">
                                        Jl. [Nama Jalan Sekretariat], Lamongan, Jawa Timur ↗
                                    </a>
                                </div>
                            </div>

                            {{-- Email --}}
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">Email</h3>
                                    <a href="mailto:hmilamongan@example.com" class="mt-1 block text-sm text-stone-600 hover:text-hmi-dark">
                                        hmilamongan@example.com
                                    </a>
                                </div>
                            </div>

                            {{-- Telepon / WhatsApp --}}
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-hmi-dark text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-1.257.628a11.042 11.042 0 005.516 5.516l.628-1.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-hmi-ink">Telepon / WhatsApp</h3>
                                    <a href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer" class="mt-1 block text-sm text-stone-600 hover:text-hmi-dark">
                                        +62 812-3456-7890
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- Media Sosial --}}
                        <div class="mt-10 border-t border-stone-100 pt-6">
                            <p class="text-sm font-bold text-hmi-ink">Ikuti Media Sosial Kami</p>
                            <div class="mt-3 flex items-center gap-3">
                                <a href="#" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
                                   class="flex h-9 w-9 items-center justify-center rounded-full bg-hmi-dark text-white transition hover:bg-hmi">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                                        <path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"></path>
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                                    </svg>
                                </a>
                                <a href="#" target="_blank" rel="noopener noreferrer" aria-label="YouTube"
                                   class="flex h-9 w-9 items-center justify-center rounded-full bg-hmi-dark text-white transition hover:bg-hmi">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M23.5 6.2a3 3 0 00-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 00.5 6.2 31.3 31.3 0 000 12a31.3 31.3 0 00.5 5.8 3 3 0 002.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 002.1-2.1A31.3 31.3 0 0024 12a31.3 31.3 0 00-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"></path>
                                    </svg>
                                </a>
                                <a href="#" target="_blank" rel="noopener noreferrer" aria-label="TikTok"
                                   class="flex h-9 w-9 items-center justify-center rounded-full bg-hmi-dark text-white transition hover:bg-hmi">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.34 0 .66.06.96.16V8.98a6.34 6.34 0 00-.96-.08A6.33 6.33 0 003 15.23 6.33 6.33 0 009.33 21.5a6.33 6.33 0 006.34-6.33V8.7a8.18 8.18 0 004.76 1.52V6.77a4.85 4.85 0 01-.84-.08z"></path>
                                    </svg>
                                </a>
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
                                    <label for="nama" class="block text-sm font-semibold text-stone-700">Nama Lengkap</label>
                                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                                <div>
                                    <label for="instansi" class="block text-sm font-semibold text-stone-700">Komisariat / Instansi</label>
                                    <input type="text" id="instansi" name="instansi" placeholder="Opsional"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="telepon" class="block text-sm font-semibold text-stone-700">No. WhatsApp / Telepon</label>
                                    <input type="text" id="telepon" name="telepon" placeholder="08xxxxxxxxxx"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                                <div>
                                    <label for="email" class="block text-sm font-semibold text-stone-700">Email</label>
                                    <input type="email" id="email" name="email" placeholder="nama@email.com"
                                           class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                                </div>
                            </div>

                            <div>
                                <label for="subjek" class="block text-sm font-semibold text-stone-700">Subjek</label>
                                <input type="text" id="subjek" name="subjek" placeholder="Perihal pesan"
                                       class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20">
                            </div>

                            <div>
                                <label for="pesan" class="block text-sm font-semibold text-stone-700">Pesan</label>
                                <textarea id="pesan" name="pesan" rows="4" placeholder="Tulis pesan Anda di sini..."
                                          class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm text-stone-800 outline-none transition focus:border-hmi focus:bg-white focus:ring-2 focus:ring-hmi/20"></textarea>
                            </div>

                            <button type="submit"
                                    class="w-full rounded-full bg-hmi-dark px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-hmi">
                                Kirim Pesan
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>
{{-- Peta Lokasi Full-Width (Menyatu Tanpa Jarak dengan Footer) --}}
<section class="m-0 w-full overflow-hidden bg-hmi-dark p-0 leading-none">
    <iframe
        src="https://www.google.com/maps?q=-7.1243611,112.4034444&hl=id&z=16&output=embed"
        class="block h-[380px] w-full border-0"
        allowfullscreen=""
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        title="Peta Lokasi Sekretariat HMI Cabang Lamongan">
    </iframe>
</section>
</x-layouts.public>
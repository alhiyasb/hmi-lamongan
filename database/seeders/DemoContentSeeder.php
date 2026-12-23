<?php

namespace Database\Seeders;

use App\Enums\DocumentCategory;
use App\Enums\PostCategory;
use App\Enums\PostStatus;
use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Period;
use App\Models\Post;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call(OrganizationSeeder::class);

        $unit = Unit::query()->where('type', UnitType::Cabang)->first()
            ?? Unit::query()->firstOrFail();

        $period = Period::query()->where('is_active', true)->first()
            ?? Period::query()->firstOrFail();

        $author = User::query()->firstOrCreate(
            ['email' => 'redaksi.demo@hmi-lamongan.local'],
            [
                'name' => 'Redaksi Demo HMI',
                'password' => Hash::make(Str::random(32)),
                'role' => UserRole::AdminCabang,
                'unit_id' => null,
                'is_active' => false,
                'deactivated_at' => now(),
            ],
        );

        $tinyPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true,
        );
        $pngContent = $tinyPng;
        $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";

        $officerPhoto = 'officers/demo-officer.png';
        $postCover = 'posts/demo-post.png';
        $eventCover = 'events/demo-event.png';

        Storage::disk('local')->put($officerPhoto, $pngContent);
        Storage::disk('local')->put($postCover, $pngContent);
        Storage::disk('local')->put($eventCover, $pngContent);

        // Pengurus aktif periode berjalan
        $officers = [
            ['name' => 'Ahmad Fauzi', 'position' => 'Ketua Umum', 'sort_order' => 1],
            ['name' => 'Siti Rahmawati', 'position' => 'Sekretaris Umum', 'sort_order' => 2],
            ['name' => 'Budi Santoso', 'position' => 'Bendahara Umum', 'sort_order' => 3],
            ['name' => 'Dewi Lestari', 'position' => 'Ketua Bidang Kaderisasi', 'sort_order' => 4],
        ];

        foreach ($officers as $item) {
            Officer::query()->updateOrCreate(
                [
                    'unit_id' => $unit->id,
                    'period_id' => $period->id,
                    'name' => $item['name'],
                ],
                [
                    'position' => $item['position'],
                    'bio' => 'Pengurus contoh untuk pengembangan antarmuka web publik HMI Cabang Lamongan.',
                    'photo_path' => $officerPhoto,
                    'sort_order' => $item['sort_order'],
                    'is_active' => true,
                ],
            );
        }

        // Berita terbit + 1 draf
        $posts = [
            [
                'slug' => 'pelantikan-pengurus-hmi-cabang-lamongan',
                'title' => 'Pelantikan Pengurus HMI Cabang Lamongan',
                'category' => PostCategory::Berita,
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(3),
            ],
            [
                'slug' => 'diskusi-kebangsaan-mahasiswa-lamongan',
                'title' => 'Diskusi Kebangsaan Mahasiswa Lamongan',
                'category' => PostCategory::Kegiatan,
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(1),
            ],
            [
                'slug' => 'catatan-opini-peran-kader-di-era-digital',
                'title' => 'Catatan Opini: Peran Kader di Era Digital',
                'category' => PostCategory::Opini,
                'status' => PostStatus::Published,
                'published_at' => now()->subHours(6),
            ],
            [
                'slug' => 'draf-berita-internal-tidak-tampil-publik',
                'title' => 'Draf Berita Internal (Tidak Tampil Publik)',
                'category' => PostCategory::Rilis,
                'status' => PostStatus::Draft,
                'published_at' => null,
            ],
        ];

        foreach ($posts as $item) {
            Post::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'unit_id' => $unit->id,
                    'author_id' => $author->id,
                    'category' => $item['category'],
                    'title' => $item['title'],
                    'excerpt' => 'Ringkasan contoh untuk kebutuhan pengembangan tampilan publik.',
                    'body' => 'Ini adalah konten artikel contoh untuk memastikan tata letak, tipografi, dan pemuatan gambar di halaman berita publik berjalan dengan baik.',
                    'cover_image_path' => $postCover,
                    'status' => $item['status'],
                    'published_at' => $item['published_at'],
                ],
            );
        }

        // Agenda mendatang + 1 agenda lampau
        $events = [
            [
                'slug' => 'latihan-kader-1-lk-1-lamongan',
                'title' => 'Latihan Kader I (LK I) HMI Lamongan',
                'starts_at' => now()->addDays(7)->setTime(8, 0),
                'ends_at' => now()->addDays(9)->setTime(16, 0),
                'location' => 'Sekretariat HMI Cabang Lamongan',
            ],
            [
                'slug' => 'seminar-publik-literasi-digital',
                'title' => 'Seminar Publik Literasi Digital',
                'starts_at' => now()->addDays(14)->setTime(9, 0),
                'ends_at' => now()->addDays(14)->setTime(12, 0),
                'location' => 'Aula Pemuda Lamongan',
            ],
            [
                'slug' => 'rapat-kerja-awal-periode',
                'title' => 'Rapat Kerja Awal Periode',
                'starts_at' => now()->subDays(10)->setTime(9, 0),
                'ends_at' => now()->subDays(10)->setTime(15, 0),
                'location' => 'Lamongan',
            ],
        ];

        foreach ($events as $item) {
            Event::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'unit_id' => $unit->id,
                    'created_by' => $author->id,
                    'title' => $item['title'],
                    'location' => $item['location'],
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'],
                    'registration_url' => 'https://example.test/daftar/'.$item['slug'],
                    'description' => 'Deskripsi agenda contoh untuk pengujian antarmuka jadwal dan pendaftaran.',
                    'cover_image_path' => $eventCover,
                    'is_published' => true,
                ],
            );
        }

        // Galeri terbit
        foreach ([1, 2, 3] as $index) {
            $galleryImage = "galleries/demo-gallery-{$index}.png";
            Storage::disk('local')->put($galleryImage, $pngContent);

            Gallery::query()->updateOrCreate(
                [
                    'unit_id' => $unit->id,
                    'title' => "Dokumentasi Kegiatan #{$index}",
                ],
                [
                    'uploaded_by' => $author->id,
                    'caption' => 'Foto dokumentasi contoh untuk tampilan galeri publik.',
                    'image_path' => $galleryImage,
                    'taken_at' => now()->subDays($index * 2)->toDateString(),
                    'is_published' => true,
                ],
            );
        }

        // Dokumen publik terbit
        $documents = [
            [
                'title' => 'Panduan Administrasi Cabang (Contoh)',
                'category' => DocumentCategory::Panduan,
                'original_name' => 'panduan-administrasi-demo.pdf',
            ],
            [
                'title' => 'Surat Keputusan Contoh Periode Berjalan',
                'category' => DocumentCategory::Sk,
                'original_name' => 'sk-periode-demo.pdf',
            ],
        ];

        foreach ($documents as $item) {
            $docPath = 'documents/'.$item['original_name'];
            Storage::disk('local')->put($docPath, $pdfContent);

            Document::query()->updateOrCreate(
                [
                    'unit_id' => $unit->id,
                    'title' => $item['title'],
                ],
                [
                    'uploaded_by' => $author->id,
                    'slug' => Str::slug($item['title']),
                    'category' => $item['category'],
                    'description' => 'Dokumen contoh untuk pengujian daftar unduhan publik.',
                    'file_path' => $docPath,
                    'original_name' => $item['original_name'],
                    'mime_type' => 'application/pdf',
                    'size_bytes' => strlen($pdfContent),
                    'checksum_sha256' => hash('sha256', $pdfContent),
                    'is_published' => true,
                    'published_at' => now()->subDay(),
                ],
            );
        }
    }
}

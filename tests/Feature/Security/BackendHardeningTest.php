<?php

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('menyertakan security headers pada respons web', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('membatasi frekuensi unduhan dokumen dengan rate limiting', function (): void {
    Storage::fake('local');

    $unit = Unit::factory()->create();
    $uploader = User::factory()->create([
        'role' => UserRole::AdminCabang,
        'unit_id' => null,
    ]);

    $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    Storage::disk('local')->put('documents/throttle-test.pdf', $pdfContent);

    $document = Document::factory()->create([
        'unit_id' => $unit->id,
        'uploaded_by' => $uploader->id,
        'file_path' => 'documents/throttle-test.pdf',
        'is_published' => true,
        'published_at' => now()->subMinute(),
    ]);

    for ($i = 0; $i < 30; $i++) {
        $this->get(route('documents.download', $document))->assertOk();
    }

    $this->get(route('documents.download', $document))->assertStatus(429);
});

<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(4, false), '.');

        return [
            'unit_id' => Unit::factory(),
            'uploaded_by' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'category' => DocumentCategory::Panduan,
            'description' => fake()->sentence(),
            'file_path' => fn (): string => 'documents/'.Str::uuid().'.pdf',
            'original_name' => 'panduan-organisasi.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 512_000),
            'checksum_sha256' => fn (): string => hash('sha256', (string) Str::uuid()),
            'published_at' => null,
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\AttachmentCategory;
use App\Enums\AttachmentVisibility;
use App\Models\ActivityReport;
use App\Models\Attachment;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'uploaded_by' => User::factory(),
            'attachable_type' => Program::class,
            'attachable_id' => Program::factory(),
            'disk' => 'local',
            'path' => fn (): string => 'attachments/'.Str::uuid().'.pdf',
            'original_name' => 'dokumen-kegiatan.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 512_000),
            'checksum_sha256' => fn (): string => hash('sha256', (string) Str::uuid()),
            'category' => AttachmentCategory::Document,
            'visibility' => AttachmentVisibility::Private,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Attachment $attachment): void {
            if ($attachment->getAttribute('unit_id') !== null) {
                return;
            }

            $attachable = $attachment->attachable;

            if ($attachable instanceof Program || $attachable instanceof ActivityReport) {
                $attachment->unit_id = $attachable->unit_id;
            } else {
                $attachment->unit_id = Unit::factory()->create()->id;
            }
        });
    }
}

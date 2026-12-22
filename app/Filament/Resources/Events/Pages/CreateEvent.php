<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null);
        $programId = ContentScope::resolveProgramId($data['program_id'] ?? null, $unitId);
        $coverPath = null;
        $rawCover = $data['uploaded_cover'] ?? null;

        if ($rawCover !== null && $rawCover !== [] && $rawCover !== '') {
            $stored = SafeUpload::store(
                $rawCover,
                'events',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_cover',
            );
            $coverPath = $stored['path'];
        }

        try {
            $event = new Event;
            $event->fill([
                'program_id' => $programId,
                'title' => $data['title'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'location' => $data['location'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'] ?? null,
                'registration_url' => $data['registration_url'] ?? null,
            ]);
            $event->forceFill([
                'unit_id' => $unitId,
                'created_by' => $user->id,
                'cover_image_path' => $coverPath,
                'is_published' => false,
            ]);
            $event->save();

            return $event;
        } catch (Throwable $e) {
            SafeUpload::deleteIfExists($coverPath, 'events');
            throw $e;
        }
    }
}

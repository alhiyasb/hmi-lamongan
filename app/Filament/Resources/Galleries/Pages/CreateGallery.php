<?php

namespace App\Filament\Resources\Galleries\Pages;

use App\Filament\Resources\Galleries\GalleryResource;
use App\Models\Gallery;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateGallery extends CreateRecord
{
    protected static string $resource = GalleryResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null);
        $programId = ContentScope::resolveProgramId($data['program_id'] ?? null, $unitId);

        $stored = SafeUpload::store(
            $data['uploaded_image'] ?? null,
            'galleries',
            SafeUpload::IMAGE_MIME_EXTENSIONS,
            SafeUpload::MAX_IMAGE_BYTES,
            'uploaded_image',
        );

        try {
            $gallery = new Gallery;
            $gallery->fill([
                'program_id' => $programId,
                'title' => $data['title'],
                'caption' => $data['caption'] ?? null,
                'taken_at' => $data['taken_at'] ?? null,
                'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ]);
            $gallery->forceFill([
                'unit_id' => $unitId,
                'uploaded_by' => $user->id,
                'image_path' => $stored['path'],
                'is_published' => false,
            ]);
            $gallery->save();

            return $gallery;
        } catch (Throwable $e) {
            SafeUpload::deleteIfExists($stored['path'], 'galleries');
            throw $e;
        }
    }
}

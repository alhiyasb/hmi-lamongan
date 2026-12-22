<?php

namespace App\Filament\Resources\Galleries\Pages;

use App\Filament\Resources\Galleries\GalleryResource;
use App\Models\Gallery;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditGallery extends EditRecord
{
    protected static string $resource = GalleryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...GalleryResource::workflowActions(),
            GalleryResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Gallery) {
            abort(404);
        }

        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null, $record->unit_id);
        $programId = ContentScope::resolveProgramId($data['program_id'] ?? null, $unitId);
        $oldPath = $record->image_path;
        $newPath = $oldPath;
        $uploadedNew = false;

        $rawFile = $data['uploaded_image'] ?? null;

        if ($rawFile !== null && $rawFile !== [] && $rawFile !== '') {
            $stored = SafeUpload::store(
                $rawFile,
                'galleries',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_image',
            );
            $newPath = $stored['path'];
            $uploadedNew = true;
        }

        try {
            $record->fill([
                'program_id' => $programId,
                'title' => $data['title'],
                'caption' => $data['caption'] ?? null,
                'taken_at' => $data['taken_at'] ?? null,
                'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ]);
            $record->forceFill([
                'unit_id' => $unitId,
                'image_path' => $newPath,
            ]);
            $record->save();
        } catch (Throwable $e) {
            if ($uploadedNew) {
                SafeUpload::deleteIfExists($newPath, 'galleries');
            }
            throw $e;
        }

        if ($oldPath !== $newPath) {
            SafeUpload::deleteIfExists($oldPath, 'galleries');
        }

        return $record;
    }
}

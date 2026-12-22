<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...EventResource::workflowActions(),
            EventResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Event) {
            abort(404);
        }

        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null, $record->unit_id);
        $programId = ContentScope::resolveProgramId($data['program_id'] ?? null, $unitId);
        $oldPath = $record->cover_image_path;
        $newPath = $oldPath;
        $uploadedNew = false;
        $rawCover = $data['uploaded_cover'] ?? null;

        if ($rawCover !== null && $rawCover !== [] && $rawCover !== '') {
            $stored = SafeUpload::store(
                $rawCover,
                'events',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_cover',
            );
            $newPath = $stored['path'];
            $uploadedNew = true;
        } elseif (! empty($data['remove_cover'])) {
            $newPath = null;
        }

        try {
            $record->fill([
                'program_id' => $programId,
                'title' => $data['title'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'location' => $data['location'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'] ?? null,
                'registration_url' => $data['registration_url'] ?? null,
            ]);
            $record->forceFill([
                'unit_id' => $unitId,
                'cover_image_path' => $newPath,
            ]);
            $record->save();
        } catch (Throwable $e) {
            if ($uploadedNew) {
                SafeUpload::deleteIfExists($newPath, 'events');
            }
            throw $e;
        }

        if ($oldPath !== $newPath) {
            SafeUpload::deleteIfExists($oldPath, 'events');
        }

        return $record;
    }
}

<?php

namespace App\Filament\Resources\Officers\Pages;

use App\Filament\Resources\Officers\OfficerResource;
use App\Models\Officer;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditOfficer extends EditRecord
{
    protected static string $resource = OfficerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...OfficerResource::workflowActions(),
            OfficerResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Officer) {
            abort(404);
        }

        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null, $record->unit_id);
        $oldPath = $record->photo_path;
        $newPath = $oldPath;
        $uploadedNew = false;
        $rawPhoto = $data['uploaded_photo'] ?? null;

        if ($rawPhoto !== null && $rawPhoto !== [] && $rawPhoto !== '') {
            $stored = SafeUpload::store(
                $rawPhoto,
                'officers',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_photo',
            );
            $newPath = $stored['path'];
            $uploadedNew = true;
        } elseif (! empty($data['remove_photo'])) {
            $newPath = null;
        }

        try {
            $record->fill([
                'period_id' => $data['period_id'],
                'division_id' => $data['division_id'] ?? null,
                'name' => $data['name'],
                'position' => $data['position'],
                'bio' => $data['bio'] ?? null,
                'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ]);
            $record->forceFill([
                'unit_id' => $unitId,
                'photo_path' => $newPath,
            ]);
            $record->save();
        } catch (Throwable $e) {
            if ($uploadedNew) {
                SafeUpload::deleteIfExists($newPath, 'officers');
            }
            throw $e;
        }

        if ($oldPath !== $newPath) {
            SafeUpload::deleteIfExists($oldPath, 'officers');
        }

        return $record;
    }
}

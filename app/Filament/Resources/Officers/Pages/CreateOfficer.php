<?php

namespace App\Filament\Resources\Officers\Pages;

use App\Filament\Resources\Officers\OfficerResource;
use App\Models\Officer;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateOfficer extends CreateRecord
{
    protected static string $resource = OfficerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null);
        $photoPath = null;
        $rawPhoto = $data['uploaded_photo'] ?? null;

        if ($rawPhoto !== null && $rawPhoto !== [] && $rawPhoto !== '') {
            $stored = SafeUpload::store(
                $rawPhoto,
                'officers',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_photo',
            );
            $photoPath = $stored['path'];
        }

        try {
            $officer = new Officer;
            $officer->fill([
                'period_id' => $data['period_id'],
                'division_id' => $data['division_id'] ?? null,
                'name' => $data['name'],
                'position' => $data['position'],
                'bio' => $data['bio'] ?? null,
                'sort_order' => isset($data['sort_order']) && is_numeric($data['sort_order']) ? (int) $data['sort_order'] : 0,
            ]);
            $officer->forceFill([
                'unit_id' => $unitId,
                'photo_path' => $photoPath,
                'is_active' => true,
            ]);
            $officer->save();

            return $officer;
        } catch (Throwable $e) {
            SafeUpload::deleteIfExists($photoPath, 'officers');
            throw $e;
        }
    }
}

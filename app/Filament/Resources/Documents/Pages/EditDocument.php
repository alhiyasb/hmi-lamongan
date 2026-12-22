<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...DocumentResource::workflowActions(),
            DocumentResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Document) {
            abort(404);
        }

        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null, $record->unit_id);
        $oldPath = $record->file_path;
        $newPath = $oldPath;
        $mimeType = $record->mime_type;
        $sizeBytes = $record->size_bytes;
        $checksum = $record->checksum_sha256;
        $extension = SafeUpload::DOCUMENT_MIME_EXTENSIONS[$mimeType] ?? 'bin';
        $uploadedNew = false;

        $rawFile = $data['uploaded_file'] ?? null;

        if ($rawFile !== null && $rawFile !== [] && $rawFile !== '') {
            $stored = SafeUpload::store(
                $rawFile,
                'documents',
                SafeUpload::DOCUMENT_MIME_EXTENSIONS,
                SafeUpload::MAX_DOCUMENT_BYTES,
                'uploaded_file',
            );
            $newPath = $stored['path'];
            $mimeType = $stored['mime_type'];
            $sizeBytes = $stored['size_bytes'];
            $checksum = $stored['checksum_sha256'];
            $extension = $stored['extension'];
            $uploadedNew = true;
        }

        $customName = isset($data['original_name']) && is_string($data['original_name'])
            ? trim($data['original_name'])
            : $record->original_name;

        try {
            $record->fill([
                'title' => $data['title'],
                'slug' => $data['slug'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'original_name' => SafeUpload::sanitizeFilename($customName, $extension),
            ]);
            $record->forceFill([
                'unit_id' => $unitId,
                'file_path' => $newPath,
                'mime_type' => $mimeType,
                'size_bytes' => $sizeBytes,
                'checksum_sha256' => $checksum,
            ]);
            $record->save();
        } catch (Throwable $e) {
            if ($uploadedNew) {
                SafeUpload::deleteIfExists($newPath, 'documents');
            }
            throw $e;
        }

        if ($oldPath !== $newPath) {
            SafeUpload::deleteIfExists($oldPath, 'documents');
        }

        return $record;
    }
}

<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null);

        $stored = SafeUpload::store(
            $data['uploaded_file'] ?? null,
            'documents',
            SafeUpload::DOCUMENT_MIME_EXTENSIONS,
            SafeUpload::MAX_DOCUMENT_BYTES,
            'uploaded_file',
        );

        $customName = isset($data['original_name']) && is_string($data['original_name'])
            ? trim($data['original_name'])
            : '';

        $originalName = $customName !== ''
            ? SafeUpload::sanitizeFilename($customName, $stored['extension'])
            : $stored['original_name'];

        try {
            $document = new Document;
            $document->fill([
                'title' => $data['title'],
                'slug' => $data['slug'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'original_name' => $originalName,
            ]);
            $document->forceFill([
                'unit_id' => $unitId,
                'uploaded_by' => $user->id,
                'file_path' => $stored['path'],
                'mime_type' => $stored['mime_type'],
                'size_bytes' => $stored['size_bytes'],
                'checksum_sha256' => $stored['checksum_sha256'],
                'is_published' => false,
                'published_at' => null,
            ]);
            $document->save();

            return $document;
        } catch (Throwable $e) {
            SafeUpload::deleteIfExists($stored['path'], 'documents');
            throw $e;
        }
    }
}

<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...PostResource::workflowActions(),
            PostResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Post) {
            abort(404);
        }

        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null, $record->unit_id);
        $oldPath = $record->cover_image_path;
        $newPath = $oldPath;
        $uploadedNew = false;
        $rawCover = $data['uploaded_cover'] ?? null;

        if ($rawCover !== null && $rawCover !== [] && $rawCover !== '') {
            $stored = SafeUpload::store(
                $rawCover,
                'posts',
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
                'title' => $data['title'],
                'slug' => $data['slug'],
                'category' => $data['category'],
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'],
            ]);
            $record->forceFill([
                'unit_id' => $unitId,
                'cover_image_path' => $newPath,
            ]);
            $record->save();
        } catch (Throwable $e) {
            if ($uploadedNew) {
                SafeUpload::deleteIfExists($newPath, 'posts');
            }
            throw $e;
        }

        if ($oldPath !== $newPath) {
            SafeUpload::deleteIfExists($oldPath, 'posts');
        }

        return $record;
    }
}

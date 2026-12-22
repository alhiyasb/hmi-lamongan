<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Enums\PostStatus;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentScope;
use App\Support\SafeUpload;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $unitId = ContentScope::resolveUnitId($user, $data['unit_id'] ?? null);
        $coverPath = null;
        $rawCover = $data['uploaded_cover'] ?? null;

        if ($rawCover !== null && $rawCover !== [] && $rawCover !== '') {
            $stored = SafeUpload::store(
                $rawCover,
                'posts',
                SafeUpload::IMAGE_MIME_EXTENSIONS,
                SafeUpload::MAX_IMAGE_BYTES,
                'uploaded_cover',
            );
            $coverPath = $stored['path'];
        }

        try {
            $post = new Post;
            $post->fill([
                'title' => $data['title'],
                'slug' => $data['slug'],
                'category' => $data['category'],
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'],
            ]);
            $post->forceFill([
                'unit_id' => $unitId,
                'author_id' => $user->id,
                'cover_image_path' => $coverPath,
                'status' => PostStatus::Draft,
                'published_at' => null,
            ]);
            $post->save();

            return $post;
        } catch (Throwable $e) {
            SafeUpload::deleteIfExists($coverPath, 'posts');
            throw $e;
        }
    }
}

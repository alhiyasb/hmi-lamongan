<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Officer;
use App\Models\Post;
use App\Models\User;
use App\Support\SafeUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): StreamedResponse
    {
        return match ($type) {
            'officer' => $this->serveOfficer($request, $id),
            'post' => $this->servePost($request, $id),
            'event' => $this->serveEvent($request, $id),
            'gallery' => $this->serveGallery($request, $id),
            default => abort(404),
        };
    }

    private function serveOfficer(Request $request, int $id): StreamedResponse
    {
        $officer = Officer::query()->findOrFail($id);

        return $this->authorizeAndServe($request, $officer, $officer->is_active, $officer->photo_path, 'officers');
    }

    private function servePost(Request $request, int $id): StreamedResponse
    {
        $post = Post::query()->findOrFail($id);
        $isPublic = $post->status === PostStatus::Published
            && $post->published_at !== null
            && $post->published_at->lte(now());

        return $this->authorizeAndServe($request, $post, $isPublic, $post->cover_image_path, 'posts');
    }

    private function serveEvent(Request $request, int $id): StreamedResponse
    {
        $event = Event::query()->findOrFail($id);

        return $this->authorizeAndServe($request, $event, $event->is_published, $event->cover_image_path, 'events');
    }

    private function serveGallery(Request $request, int $id): StreamedResponse
    {
        $gallery = Gallery::query()->findOrFail($id);

        return $this->authorizeAndServe($request, $gallery, $gallery->is_published, $gallery->image_path, 'galleries');
    }

    private function authorizeAndServe(
        Request $request,
        Model $model,
        bool $isPublic,
        ?string $path,
        string $prefix,
    ): StreamedResponse {
        if (! $isPublic) {
            $user = $request->user();

            if (! $user instanceof User) {
                abort(404);
            }

            abort_unless($user->can('view', $model), 403);
        }

        if (! SafeUpload::isSafePath($path, $prefix) || ! is_string($path) || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $mimeType = Storage::disk('local')->mimeType($path);

        if (! is_string($mimeType) || ! array_key_exists($mimeType, SafeUpload::IMAGE_MIME_EXTENSIONS)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $isPublic ? 'public, max-age=3600' : 'private, no-store',
        ]);
    }
}

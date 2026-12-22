<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Attachments\AttachmentResource;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentDownloadController extends Controller
{
    public function __invoke(Request $request, Attachment $attachment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->can('download', $attachment), 403);

        if (
            $attachment->disk !== 'local'
            || $attachment->path === ''
            || str_contains($attachment->path, '..')
            || str_starts_with($attachment->path, '/')
            || ! Storage::disk('local')->exists($attachment->path)
        ) {
            abort(404);
        }

        $extension = AttachmentResource::ALLOWED_MIME_EXTENSIONS[$attachment->mime_type] ?? 'bin';
        $safeName = AttachmentResource::sanitizeFilename($attachment->original_name, $extension);

        return Storage::disk('local')->download($attachment->path, $safeName, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}

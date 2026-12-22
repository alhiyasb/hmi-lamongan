<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function __invoke(Request $request, Document $document): StreamedResponse
    {
        $isPublished = $document->is_published
            && $document->published_at !== null
            && $document->published_at->lte(now());

        if (! $isPublished) {
            $user = $request->user();

            if (! $user instanceof User) {
                abort(404);
            }

            abort_unless($user->can('view', $document), 403);
        }

        if (! SafeUpload::isSafePath($document->file_path, 'documents') || ! Storage::disk('local')->exists($document->file_path)) {
            abort(404);
        }

        $mimeType = array_key_exists($document->mime_type, SafeUpload::DOCUMENT_MIME_EXTENSIONS)
            ? $document->mime_type
            : 'application/octet-stream';

        $downloadName = SafeUpload::sanitizeFilename($document->original_name, 'bin');

        return Storage::disk('local')->download($document->file_path, $downloadName, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $isPublished ? 'public, max-age=300' : 'private, no-store',
        ]);
    }
}

<?php

namespace App\Filament\Resources\Attachments\Pages;

use App\Enums\AttachmentCategory;
use App\Enums\AttachmentVisibility;
use App\Filament\Resources\Attachments\AttachmentResource;
use App\Models\ActivityReport;
use App\Models\Attachment;
use App\Models\Program;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateAttachment extends CreateRecord
{
    protected static string $resource = AttachmentResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->can('create', Attachment::class), 403);

        $attachableType = $data['attachable_type'] ?? null;
        $attachableId = isset($data['attachable_id']) && is_numeric($data['attachable_id']) ? (int) $data['attachable_id'] : null;

        if (! is_string($attachableType) || ! in_array($attachableType, [Program::class, ActivityReport::class], true) || $attachableId === null) {
            throw ValidationException::withMessages(['attachable_id' => 'Dokumen terkait wajib dipilih.']);
        }

        $attachable = $attachableType === Program::class
            ? Program::query()->find($attachableId)
            : ActivityReport::query()->find($attachableId);

        if (! $attachable instanceof Program && ! $attachable instanceof ActivityReport) {
            throw ValidationException::withMessages(['attachable_id' => 'Dokumen terkait tidak ditemukan.']);
        }

        abort_unless($actor->canManageUnit($attachable->unit_id), 403);

        $rawFile = $data['uploaded_file'] ?? null;
        $uploadedFile = is_array($rawFile) ? Arr::first($rawFile) : $rawFile;

        if (! $uploadedFile instanceof UploadedFile) {
            throw ValidationException::withMessages(['uploaded_file' => 'Berkas lampiran wajib diunggah.']);
        }

        $mimeType = $uploadedFile->getMimeType();

        if (! is_string($mimeType) || ! array_key_exists($mimeType, AttachmentResource::ALLOWED_MIME_EXTENSIONS)) {
            throw ValidationException::withMessages(['uploaded_file' => 'Tipe berkas tidak diizinkan.']);
        }

        $realPath = $uploadedFile->getRealPath();

        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages(['uploaded_file' => 'Berkas unggahan tidak dapat dibaca.']);
        }

        $checksum = hash_file('sha256', $realPath);

        if ($checksum === false) {
            throw ValidationException::withMessages(['uploaded_file' => 'Gagal menghitung checksum berkas.']);
        }

        $extension = AttachmentResource::ALLOWED_MIME_EXTENSIONS[$mimeType];
        $directory = 'attachments/'.$attachable->unit_id;
        $filename = Str::uuid()->toString().'.'.$extension;

        $storedPath = Storage::disk('local')->putFileAs($directory, $uploadedFile, $filename, [
            'visibility' => 'private',
        ]);

        if ($storedPath === false) {
            throw ValidationException::withMessages(['uploaded_file' => 'Gagal menyimpan berkas ke penyimpanan privat.']);
        }

        $sizeBytes = Storage::disk('local')->size($storedPath);
        $rawOriginalName = isset($data['original_name']) && is_string($data['original_name']) && trim($data['original_name']) !== ''
            ? $data['original_name']
            : $uploadedFile->getClientOriginalName();
        $safeOriginalName = AttachmentResource::sanitizeFilename($rawOriginalName, $extension);

        $rawCategory = $data['category'] ?? AttachmentCategory::Document->value;
        $category = $rawCategory instanceof AttachmentCategory
            ? $rawCategory
            : (is_string($rawCategory) ? (AttachmentCategory::tryFrom($rawCategory) ?? AttachmentCategory::Document) : AttachmentCategory::Document);

        try {
            $attachment = new Attachment;
            $attachment->forceFill([
                'unit_id' => $attachable->unit_id,
                'uploaded_by' => $actor->id,
                'attachable_type' => $attachable::class,
                'attachable_id' => $attachable->id,
                'disk' => 'local',
                'path' => $storedPath,
                'original_name' => $safeOriginalName,
                'mime_type' => $mimeType,
                'size_bytes' => $sizeBytes,
                'checksum_sha256' => $checksum,
                'category' => $category,
                'visibility' => AttachmentVisibility::Private,
            ])->save();

            return $attachment;
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);

            throw $exception;
        }
    }
}

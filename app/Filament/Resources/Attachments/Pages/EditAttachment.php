<?php

namespace App\Filament\Resources\Attachments\Pages;

use App\Enums\AttachmentCategory;
use App\Filament\Resources\Attachments\AttachmentResource;
use App\Models\Attachment;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAttachment extends EditRecord
{
    protected static string $resource = AttachmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        abort_unless($record instanceof Attachment && $actor instanceof User && $actor->can('update', $record), 403);

        $rawOriginalName = isset($data['original_name']) && is_string($data['original_name']) && trim($data['original_name']) !== ''
            ? $data['original_name']
            : $record->original_name;

        $extension = AttachmentResource::ALLOWED_MIME_EXTENSIONS[$record->mime_type] ?? 'bin';
        $safeOriginalName = AttachmentResource::sanitizeFilename($rawOriginalName, $extension);

        $rawCategory = $data['category'] ?? $record->category;
        $category = $rawCategory instanceof AttachmentCategory
            ? $rawCategory
            : (is_string($rawCategory) ? (AttachmentCategory::tryFrom($rawCategory) ?? $record->category) : $record->category);

        $record->forceFill([
            'original_name' => $safeOriginalName,
            'category' => $category,
        ])->save();

        return $record;
    }
}

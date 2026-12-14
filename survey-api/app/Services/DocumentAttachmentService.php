<?php

namespace App\Services;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentAttachment;
use App\Models\DMS\DocumentTransitionEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentAttachmentService
{
    public function store(
        Document $document,
        UploadedFile $file,
        User $uploader,
        ?DocumentTransitionEvent $event = null,
    ): DocumentAttachment {
        $folder = "dms/memos/{$document->public_id}";
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = Str::uuid().'.'.$extension;
        $path = $file->storeAs($folder, $filename, 'public');
        if ($path === false) {
            throw new \RuntimeException('The attachment could not be stored.');
        }

        try {
            return DocumentAttachment::create([
                'document_id' => $document->id,
                'transition_event_id' => $event?->id,
                'uploaded_by' => $uploader->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }
    }

    public function delete(DocumentAttachment $attachment): void
    {
        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();
    }
}

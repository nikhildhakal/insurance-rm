<?php

namespace App\Services;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentVersion;
use App\Models\DMS\DocumentWorkflowAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentVersionService
{
    /**
     * Upload a new version file and make it current.
     */
    public function upload(Document $document, User $actor, array $data): DocumentVersion
    {
        return DB::transaction(function () use ($document, $actor, $data) {
            [$major, $minor] = $this->nextVersionNumber(
                $document,
                $data['bump']
            );

            $folder = 'dms/documents/versions';
            $disk = Storage::disk('public');

            if (!$disk->exists($folder)) {
                $disk->makeDirectory($folder);
            }

            // Store file
            $file     = $data['file'];
            $filePath = $file->store($folder, 'public');

            // Demote all existing versions
            $document->versions()->update(['is_current' => false]);

            // Create new version row
            $version = DocumentVersion::create([
                'document_id'    => $document->id,
                'uploaded_by'    => $actor->id,
                'major'          => $major,
                'minor'          => $minor,
                'file_path'      => $filePath,
                'mime_type'      => $file->getMimeType(),
                'file_size'      => $file->getSize(),
                'change_summary' => $data['change_summary'] ?? null,
                'is_current'     => true,
            ]);

            // Keep document's own file columns in sync
            $document->update([
                'file_path'          => $filePath,
                'mime_type'          => $file->getMimeType(),
                'file_size'          => $file->getSize(),
                'current_version_id' => $version->id,
            ]);

            $changeSummary = $data['change_summary'] ?? null;

            DocumentWorkflowAction::create([
                'document_id'  => $document->id,
                'action'       => 'version_upload',
                'from_user_id' => $actor->id,
                'to_user_id'   => null,
                'remarks' => $version->versionLabel() . ($changeSummary ? ' — ' . $changeSummary : ''),
                'acted_at'     => now(),
            ]);

            return $version;
        });
    }

    /**
     * Restore an older version as current.
     * Does not re-upload — just swaps the pointer.
     */
    public function restore(Document $document, DocumentVersion $version, User $actor): DocumentVersion
    {
        return DB::transaction(function () use ($document, $version, $actor) {
            // Demote all versions
            $document->versions()->update(['is_current' => false]);

            // Promote the target
            $version->update(['is_current' => true]);

            // Sync document columns back to this version's file
            $document->update([
                'file_path'          => $version->file_path,
                'mime_type'          => $version->mime_type,
                'file_size'          => $version->file_size,
                'current_version_id' => $version->id,
            ]);

            DocumentWorkflowAction::create([
                'document_id'  => $document->id,
                'action'       => 'version_restore',
                'from_user_id' => $actor->id,
                'to_user_id'   => null,
                'remarks'      => "Restored to {$version->versionLabel()}",
                'acted_at'     => now(),
            ]);

            return $version;
        });
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function nextVersionNumber(Document $document, string $bump): array
    {
        $latest = $document->versions()
            ->orderByDesc('major')
            ->orderByDesc('minor')
            ->first();

        if (! $latest) {
            return [1, 0]; // first version
        }

        if ($bump === 'major') {
            return [$latest->major + 1, 0];
        }

        return [$latest->major, $latest->minor + 1];
    }
}
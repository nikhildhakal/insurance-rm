<?php

namespace App\Jobs\DMS;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PermanentlyDeleteDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public readonly int $documentId,
        public readonly array $versionFilePaths,
        public readonly ?string $documentFilePath,
        public readonly array $attachmentFilePaths = [],
    ) {}

    public function handle(): void
    {
        $disk = Storage::disk('public');
        $deleted = 0;
        $failed  = 0;

        // Delete all version files
        foreach ($this->versionFilePaths as $path) {
            if (!$path) continue;
            try {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                    $deleted++;
                }
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        foreach ($this->attachmentFilePaths as $path) {
            if (!$path) continue;
            try {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                    $deleted++;
                }
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        // Delete the document's own file if it differs from versions
        // (covers cases where versioning was added after initial upload)
        if (
            $this->documentFilePath &&
            !in_array($this->documentFilePath, $this->versionFilePaths, true)
        ) {
            try {
                if ($disk->exists($this->documentFilePath)) {
                    $disk->delete($this->documentFilePath);
                    $deleted++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning("PermanentlyDeleteDocumentJob: failed to delete document file", [
                    'document_id' => $this->documentId,
                    'path'        => $this->documentFilePath,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        // Try to remove the document folder if empty
        $folder = "dms/documents/{$this->documentId}";
        try {
            if ($disk->exists($folder) && empty($disk->allFiles($folder))) {
                $disk->deleteDirectory($folder);
            }
        } catch (\Throwable $e) {
        }

        $memoFolder = "dms/memos";
        try {
            if ($disk->exists($memoFolder) && empty($disk->allFiles($memoFolder))) {
                $disk->deleteDirectory($memoFolder);
            }
        } catch (\Throwable $e) {
        }
    }
}

<?php

namespace App\Jobs\DMS;

use App\Models\DMS\DocumentVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CleanOrphanedDocumentFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        $disk = Storage::disk('public');

        // All file paths that are referenced by a version row
        $knownPaths = DocumentVersion::pluck('file_path')->filter()->flip()->toArray();

        $allFiles = $disk->allFiles('dms/documents');
        $removed  = 0;

        foreach ($allFiles as $file) {
            if (!isset($knownPaths[$file])) {
                try {
                    $disk->delete($file);
                    $removed++;
                } catch (\Throwable $e) {
                    Log::warning("CleanOrphanedDocumentFilesJob: failed to delete [{$file}]");
                }
            }
        }

    }
}
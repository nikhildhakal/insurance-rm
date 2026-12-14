<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentVersion;
use App\Services\DocumentVersionService;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentVersionController extends Controller
{
    public function __construct(
        protected DocumentVersionService $versionService,
    ) {}

    /**
     * List all versions for a document.
     */
    public function index(Document $document): JsonResponse
    {
        $versions = $document->versions()
            ->with('uploadedBy:id,name')
            ->get()
            ->map(function (DocumentVersion $version) {
                $version->file_url     = FileUploadService::getDocumentUrl($version->file_path);
                $version->version_label = "v{$version->major}.{$version->minor}";
                return $version;
            });

        return response()->json($versions);
    }

    /**
     * Upload a new version.
     */
    public function store(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'file'           => ['required', 'file', 'max:51200'], // 50MB
            'bump'           => ['required', 'in:minor,major'],
            'change_summary' => ['nullable', 'string', 'max:500'],
        ]);

        $version = $this->versionService->upload($document, $request->user(), $data);

        return response()->json([
            'version'  => $version->load('uploadedBy:id,name'),
            'document' => $this->present($document->fresh($this->documentRelations())),
        ], 201);
    }

    private function documentRelations(): array
    {
        return [
            'category',
            'creator',
            'modifier',
            'deleter',
            'approvedBy',
            'workflow',
            'currentStep',
            'currentVersionRecord',  // add this
            'workflowActions.fromUser',
            'workflowActions.toUser',
            'signedBy'
        ];
    }

    /**
     * Restore an older version as current.
     */
    public function restore(Request $request, Document $document, DocumentVersion $version): JsonResponse
    {
        abort_if(
            $version->document_id !== $document->id,
            404
        );

        abort_if(
            $version->is_current,
            422,
            'This version is already the current version.'
        );

        abort_unless(
            $request->user()->hasAnyRole(['admin', 'super_admin']),
            403,
            'Only admins can restore previous versions.'
        );

        $this->versionService->restore($document, $version, $request->user());

        return response()->json([
            'version'  => $version->fresh('uploadedBy:id,name'),
            'document' => $this->present($document->fresh($this->documentRelations())),
        ]);
    }

    private function present(Document $document): Document
    {
        $document->file_url        = FileUploadService::getDocumentUrl($document->file_path);
        $document->file_size_human = $this->formatBytes((int) $document->file_size);

        // Add file_url to each version so the frontend download links work
        if ($document->relationLoaded('versions')) {
            $document->versions->each(function (DocumentVersion $version) {
                $version->file_url       = FileUploadService::getDocumentUrl($version->file_path);
                $version->version_label  = "v{$version->major}.{$version->minor}";
            });
        }

        if ($document->relationLoaded('currentVersionRecord')) {
            $version = $document->currentVersionRecord;
            if ($version) {
                $version->file_url      = FileUploadService::getDocumentUrl($version->file_path);
                $version->version_label = "v{$version->major}.{$version->minor}";
            }
        }

        return $document;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = max(0, min($power, count($units) - 1));

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }
}

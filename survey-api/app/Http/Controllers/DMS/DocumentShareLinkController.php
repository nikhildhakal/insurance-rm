<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentShareLink;
use App\Services\DocumentShareLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentShareLinkController extends Controller
{
    public function __construct(
        protected DocumentShareLinkService $shareService,
    ) {}

    /**
     * List active share links for a document.
     */
    public function index(Document $document): JsonResponse
    {
        $links = $document->shareLinks()
            ->valid()
            ->with('creator:id,name')
            ->latest()
            ->get();

        return response()->json($links);
    }

    /**
     * Generate a new share link.
     */
    public function share(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $link = $this->shareService->generate(
            $document,
            $request->user(),
            $data['expires_in_days'] ?? 7
        );

        return response()->json($link->load('creator:id,name'), 201);
    }

    /**
     * Revoke a share link.
     */
    public function revoke(Request $request, Document $document, DocumentShareLink $shareLink): JsonResponse
    {
        abort_if(
            $shareLink->document_id !== $document->id,
            404
        );

        abort_unless(
            $shareLink->created_by === $request->user()->id ||
            $request->user()->hasAnyRole(['admin', 'super_admin']),
            403,
            'You do not have permission to revoke this link.'
        );

        $this->shareService->revoke($shareLink);

        return response()->json(null, 204);
    }
}
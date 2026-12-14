<?php

namespace App\Services;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentShareLink;
use App\Models\User;
use Illuminate\Support\Str;

class DocumentShareLinkService
{
    public function generate(Document $document, User $actor, ?int $expiresInDays = 7): DocumentShareLink
    {
        // One active link per document per user is enough — revoke existing first
        DocumentShareLink::where('document_id', $document->id)
            ->where('created_by', $actor->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return DocumentShareLink::create([
            'document_id' => $document->id,
            'created_by'  => $actor->id,
            'token'       => hash('sha256', Str::random(40)),
            'expires_at'  => $expiresInDays ? now()->addDays($expiresInDays) : null,
        ]);
    }

    public function revoke(DocumentShareLink $link): void
    {
        $link->update(['is_active' => false]);
    }

    public function resolve(string $token): DocumentShareLink
    {
        $link = DocumentShareLink::with('document.category')
            ->where('token', $token)
            ->firstOrFail();

        abort_if(!$link->isValid(), 410, 'This link has expired or been revoked.');
        abort_if($link->document->is_archived, 403, 'This document is no longer available.');

        // Stamp access
        $link->increment('access_count');
        $link->update(['last_accessed_at' => now()]);

        return $link;
    }
}
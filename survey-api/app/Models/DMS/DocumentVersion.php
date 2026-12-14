<?php

namespace App\Models\DMS;

use App\Models\DMS\Document;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class DocumentVersion extends Model
{
    protected $fillable = [
        'document_id',
        'uploaded_by',
        'major',
        'minor',
        'file_path',
        'mime_type',
        'file_size',
        'change_summary',
        'is_current',
    ];

    protected $casts = [
        'major'      => 'integer',
        'minor'      => 'integer',
        'file_size'  => 'integer',
        'is_current' => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Human-readable version string e.g. "v1.3"
     */
    public function versionLabel(): string
    {
        return "v{$this->major}.{$this->minor}";
    }

    /**
     * Compare — useful for sorting.
     * Returns positive if this version is newer than $other.
     */
    public function isNewerThan(self $other): bool
    {
        if ($this->major !== $other->major) {
            return $this->major > $other->major;
        }
        return $this->minor > $other->minor;
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeForDocument(Builder $query, int $documentId): Builder
    {
        return $query->where('document_id', $documentId);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('major')->orderByDesc('minor');
    }
}

<?php

namespace App\Models\DMS;

use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class FileRequestSubmission extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    
    protected $fillable = [
        'file_request_id',
        'uploader_name',
        'uploader_email',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'reviewer_remarks',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'file_size'   => 'integer',
        'reviewed_at' => 'datetime',
    ];

    protected $appends = ['file_url'];

    public function getFileUrlAttribute(): string|null
    {
        if (! $this->file_path) {
            return null;
        }

        return FileUploadService::getDocumentUrl($this->file_path);
    }

    // Relationships
    public function fileRequest(): BelongsTo
    {
        return $this->belongsTo(FileRequest::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------
 
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
 
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }
 
    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REJECTED);
    }
 
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------
 
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
 
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
 
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}

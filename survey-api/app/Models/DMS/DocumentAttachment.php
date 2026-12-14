<?php

namespace App\Models\DMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DocumentAttachment extends Model
{
    protected $fillable = [
        'public_id',
        'document_id',
        'transition_event_id',
        'uploaded_by',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attachment): void {
            if (blank($attachment->public_id)) {
                $attachment->public_id = (string) Str::uuid();
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(DocumentTransitionEvent::class, 'transition_event_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}

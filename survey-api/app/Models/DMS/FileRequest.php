<?php

namespace App\Models\DMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FileRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'created_by',
        'subject',
        'description',
        'email',
        'max_file_size_kb',
        'max_documents',
        'allowed_extensions',
        'expires_at',
        'is_active',
        'is_password_protected',
        'password',
    ];

    protected $hidden = ['password'];
 
    protected $casts = [
        'allowed_extensions' => 'array',
        'expires_at'         => 'datetime',
        'is_active'          => 'boolean',
        'is_expired'         => 'boolean',
        'is_valid'           => 'boolean',
        'is_password_protected' => 'boolean',
    ];

    protected $appends = ['is_expired', 'is_valid', 'submission_count', 'public_url'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FileRequestSubmission::class);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function getIsValidAttribute(): bool
    {
        return $this->is_active === true && !$this->is_expired;
    }

    public function getSubmissionCountAttribute(): int
    {
        return $this->submissions_count ?? $this->submissions()->count();
    }

    public function getPublicUrlAttribute(): string
    {
        return url("/file-request/{$this->public_id}");
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------
 
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
 
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('is_active', true)
                     ->where(fn (Builder $q) => $q
                         ->whereNull('expires_at')
                         ->orWhere('expires_at', '>', now())
                     );
    }
 
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
                     ->where('expires_at', '<=', now());
    }
}

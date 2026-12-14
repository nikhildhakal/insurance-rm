<?php

namespace App\Models\DMS;

use App\Models\DocumentComment;
use App\Models\DMS\DocumentVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Document extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = self::STATUS_DRAFT;
    public const STATUS_FORWARDED = 'forwarded';
    public const STATUS_RECOMMENDED = 'recommended';
    public const STATUS_APPROVED = 'approved';
    public const TYPE_FILE = 'file';
    public const TYPE_MEMO = 'memo';

    protected $appends = ['is_finalized', 'has_expiry']; // add alongside existing appends

    protected $fillable = [
        'public_id',
        'document_type',
        'category_id',
        'name',
        'description',
        'file_path',
        'mime_type',
        'file_size',
        'created_by',
        'modified_by',
        'deleted_by',
        'workflow_status',
        'approved_by',
        'approved_at',
        'approval_remarks',
        'workflow_id',
        'current_workflow_step_id',
        'current_version_id',
        'signature_path',
        'signature_type',
        'signature_remarks',
        'signed_by',
        'signed_at',
        'expires_at',
        'is_expired',
        'is_archived',
        'archived_by',
        'archived_at',
        'archive_reason',
        'unarchived_by',
        'unarchived_at',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'approved_at' => 'datetime',
        'deleted_at' => 'datetime',
        'is_finalized' => 'boolean',
        'expires_at'    => 'date',
        'archived_at'   => 'datetime',
        'unarchived_at' => 'datetime',
        'is_archived'   => 'boolean',
        'is_expired'    => 'boolean',
        'has_expiry' => 'boolean'
    ];

    /**
     * True when the document is currently sitting on a final workflow step.
     */
    public function getIsFinalizedAttribute(): bool
    {
        if (! $this->workflow_id || ! $this->current_workflow_step_id) {
            return false;
        }

        return $this->currentStep?->is_final === true;
    }

    public function getHasExpiryAttribute(): bool
    {
        return $this->expires_at !== null;
    }

    protected static function booted(): void
    {
        static::creating(function (self $document): void {
            if (blank($document->public_id)) {
                $document->public_id = (string) Str::uuid();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function unarchivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unarchived_by');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('is_archived', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_expired', true)
            ->orWhere(function (Builder $q) {
                $q->whereNotNull('expires_at')
                    ->whereDate('expires_at', '<', now());
            });
        });
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_expired', false)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', now());
            });
        });
    }

    public function scopeExpiring(Builder $query, int $withinDays = 30): Builder
    {
        return $query->whereNotNull('expires_at')
            ->where('is_expired', false)
            ->whereDate('expires_at', '<=', now()->addDays($withinDays));
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class, 'document_id')
            ->orderByDesc('major')
            ->orderByDesc('minor');
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class, 'document_id')
            ->where('is_current', true);
    }

    public function currentVersionRecord(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'current_version_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DocumentComment::class, 'document_id')
            ->whereNull('parent_id')  // top-level only; replies loaded via replies()
            ->orderBy('created_at');
    }

    public function allComments(): HasMany
    {
        return $this->hasMany(DocumentComment::class, 'document_id')
            ->orderBy('created_at');
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(DocumentShareLink::class, 'document_id');
    }

    public function workflowActions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAction::class, 'document_id')
            ->orderBy('acted_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class, 'document_id')
            ->whereNull('transition_event_id')
            ->orderBy('created_at');
    }

    public function allAttachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class, 'document_id')
            ->orderBy('created_at');
    }

    public function transitionEvents(): HasMany
    {
        return $this->hasMany(DocumentTransitionEvent::class, 'document_id')
            ->orderBy('acted_at');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflow::class, 'workflow_id');
    }
    
    public function currentStep(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'current_workflow_step_id');
    }
    
    /** All assignments across the document's lifetime. */
    public function workflowAssignments(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAssignment::class, 'document_id');
    }
    
    /** Only the open (un-closed) assignments. */
    public function activeAssignments(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAssignment::class, 'document_id')
                    ->whereNull('completed_at');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /**
     * Returns the transitions the given user is currently allowed to execute.
     *
     * Rules:
     *  - Admin / super_admin can always execute any transition from the current step.
     *  - Non-admin users must be the document creator (at the initial step) or an
     *    active assignee at the current step.
     */
    public function availableTransitionsFor(User $user): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->current_workflow_step_id) {
            return collect();
        }
    
        if (! $user->hasAnyRole(['admin', 'super_admin'])) {
            $isCreatorAtInitialStep =
                $this->currentStep?->is_initial &&
                $this->created_by === $user->id;
    
            $isActiveAssignee = $this->activeAssignments()
                ->where('user_id', $user->id)
                ->exists();
    
            if (! $isCreatorAtInitialStep && ! $isActiveAssignee) {
                return collect();
            }
        }
    
        return DocumentWorkflowTransition::with(['toStep', 'roles', 'users'])
            ->where('workflow_id', $this->workflow_id)
            ->where('from_step_id', $this->current_workflow_step_id)
            ->get();
    }
    
    public function isAtFinalStep(): bool
    {
        return (bool) $this->currentStep?->is_final;
    }
}

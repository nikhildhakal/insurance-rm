<?php

namespace App\Models\DMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentWorkflowAssignment extends Model
{
    public $timestamps = false;
 
    protected $fillable = [
        'document_id',
        'workflow_step_id',
        'user_id',
        'assigned_by',
        'assigned_at',
        'completed_at',
    ];
 
    protected $casts = [
        'assigned_at'  => 'datetime',
        'completed_at' => 'datetime',
    ];
 
    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------
 
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
 
    public function step(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'workflow_step_id');
    }
 
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
 
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
 
    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------
 
    /** Only assignments that have not been closed yet. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('completed_at');
    }
 
    /** Only assignments that have been closed. */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereNotNull('completed_at');
    }
 
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
 
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------
 
    public function isActive(): bool
    {
        return $this->completed_at === null;
    }
 
    public function complete(): void
    {
        $this->update(['completed_at' => now()]);
    }
}

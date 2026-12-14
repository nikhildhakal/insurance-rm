<?php

namespace App\Models\DMS;

use App\Models\DocumentWorkflowAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentWorkflowStep extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workflow_id',
        'name',
        'slug',
        'position',
        'is_initial',
        'is_final',
    ];
 
    protected $casts = [
        'position'   => 'integer',
        'is_initial' => 'boolean',
        'is_final'   => 'boolean',
    ];
 
    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------
 
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflow::class, 'workflow_id');
    }
 
    /** Transitions that originate from this step. */
    public function outgoingTransitions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowTransition::class, 'from_step_id');
    }
 
    /** Transitions that lead into this step. */
    public function incomingTransitions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowTransition::class, 'to_step_id');
    }
 
    /** Active assignments currently sitting at this step. */
    public function assignments(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAssignment::class, 'workflow_step_id');
    }
 
    /** Documents currently at this step. */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'current_workflow_step_id');
    }
}

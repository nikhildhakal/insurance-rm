<?php

namespace App\Models\DMS;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentWorkflowTransition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workflow_id',
        'from_step_id',
        'to_step_id',
        'name',
        'slug',
        'requires_recipient',
    ];

    protected $casts = [
        'requires_recipient' => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflow::class, 'workflow_id');
    }

    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'from_step_id');
    }

    public function toStep(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'to_step_id');
    }

    /** Roles whose members are eligible to receive the document at the destination step. */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'document_workflow_transition_roles',
            'transition_id',
            'role_id'
        );
    }

    /** Specific users explicitly eligible, regardless of role. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'document_workflow_transition_users',
            'transition_id',
            'user_id'
        );
    }

    public function actions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAction::class, 'workflow_transition_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Returns the union of users eligible via assigned roles and explicitly
     * listed users, deduplicated and sorted by name.
     */
    public function assignableUsers(): Collection
    {
        $roleUserIds = User::whereHas('roles', function (Builder $q) {
            $q->whereIn('roles.id', $this->roles()->pluck('roles.id'));
        })->pluck('id');

        $explicitUserIds = $this->users()->pluck('users.id');

        $allIds = $roleUserIds->merge($explicitUserIds)->unique();

        return User::whereIn('id', $allIds)
            ->select('id', 'name', 'email')
            ->with('roles:id,name,display_name')
            ->orderBy('name')
            ->get();
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeFromStep(Builder $query, int $stepId): Builder
    {
        return $query->where('from_step_id', $stepId);
    }
}

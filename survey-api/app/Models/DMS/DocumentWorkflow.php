<?php

namespace App\Models\DMS;

use App\Models\DMS\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DocumentWorkflow extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'name',
        'description',
        'is_active',
        'is_draft'
    ];
 
    protected $casts = [
        'is_active' => 'boolean',
        'is_draft'   => 'boolean',
        'is_in_use'  => 'boolean', // cast the appended accessor too
        'is_finalized' => 'boolean',
    ];

    protected $appends = ['is_in_use', 'is_finalized'];

    public function getIsInUseAttribute(): bool
    {
        return $this->documents()->withTrashed()->exists();
    }

    /**
     * True when at least one attached document has reached a final workflow step.
     */
    public function getIsFinalizedAttribute(): bool
    {
        return $this->documents()
            ->whereHas('currentStep', fn($q) => $q->where('is_final', true))
            ->exists();
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::uuid();
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_draft', false);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('is_draft', true);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(DocumentWorkflowStep::class, 'workflow_id')
                    ->orderBy('position');
    }
 
    public function transitions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowTransition::class, 'workflow_id')->orderBy('id');
    }
 
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'workflow_id');
    }
}

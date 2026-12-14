<?php

namespace App\Models\DMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DocumentTransitionEvent extends Model
{
    protected $fillable = [
        'public_id',
        'document_id',
        'workflow_transition_id',
        'actor_id',
        'remarks',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            if (blank($event->public_id)) {
                $event->public_id = (string) Str::uuid();
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function transition(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowTransition::class, 'workflow_transition_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowAction::class, 'transition_event_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class, 'transition_event_id');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}

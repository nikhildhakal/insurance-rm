<?php

namespace App\Models\DMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentWorkflowAction extends Model
{
    use SoftDeletes;

    public const ACTION_FORWARD = 'forward';
    public const ACTION_RECOMMEND = 'recommend';
    public const ACTION_APPROVE = 'approve';
    public const ACTION_MEMO_CREATED = 'memo_created';
    public const ACTION_MEMO_UPDATED = 'memo_updated';
    public const ACTION_MEMO_DELETED = 'memo_deleted';
    public const ACTION_MEMO_ATTACHMENT_REMOVED = 'memo_attachment_removed';
    public const ACTION_MEMO_ATTACHMENT_DOWNLOADED = 'memo_attachment_downloaded';

    protected $fillable = [
        'document_id',
        'transition_event_id',
        'workflow_transition_id',
        'from_step_id',
        'to_step_id',
        'action',
        'from_user_id',
        'to_user_id',
        'remarks',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class)->withTrashed();
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function transition(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowTransition::class, 'workflow_transition_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(DocumentTransitionEvent::class, 'transition_event_id');
    }
    
    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'from_step_id');
    }
    
    public function toStep(): BelongsTo
    {
        return $this->belongsTo(DocumentWorkflowStep::class, 'to_step_id');
    }
}

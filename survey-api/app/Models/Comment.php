<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'user_id',
        'subject',
        'policy_details',
        'assessment_summary',
        'enclosures',
        'executive_summary',
        'motor_survey',
        'vehicle_particulars',
        'driver_license',
        'survey',
        'incident_details',
        'survey_description_od',
        'survey_description_tp',
        'survey_description',
        'documents_received',
        'quotation_received',
        'invoice_received',
        'observation',
        'conclusion',
        'professional_fee',
        'annexes',
        'status',
        'loss_assessment',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the claim that owns the comment.
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    /**
     * Get the user that created the comment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

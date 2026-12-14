<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClaimStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',

        'claim_registration',
        'claim_registration_at',
        'registered_by',

        'survey_deputation',
        'survey_deputation_at',
        'deputed_by',

        'report_submitted',
        'report_submitted_at',
        'report_submitted_by',

        'report_checked',
        'report_checked_at',
        'report_checked_by',

        'claim_approved',
        'claim_approved_at',
        'approved_by',
        'approve_remark',

        'dv_sent_to_client',
        'dv_sent_to_client_at',
        'dv_sent_by',

        'dv_signed_from_client',
        'dv_signed_from_client_at',
        'signed_dv_uploaded_by',

        'forward_to_account',
        'forward_to_account_at',
        'forwarded_to_account_by',

        'claim_settlement',
        'claim_settlement_at',

        'reverted_at',
        'reverted_reason',
    ];

    protected $casts = [
        'claim_registration'        => 'boolean',
        'survey_deputation'         => 'boolean',
        'report_submitted'          => 'boolean',
        'report_checked'            => 'boolean',
        'claim_approved'            => 'boolean',
        'dv_sent_to_client'         => 'boolean',
        'dv_signed_from_client'     => 'boolean',
        'forward_to_account'        => 'boolean',
        'claim_settlement'          => 'boolean',
        'claim_registration_at'     => 'datetime',
        'survey_deputation_at'      => 'datetime',
        'report_submitted_at'       => 'datetime',
        'report_checked_at'         => 'datetime',
        'claim_approved_at'         => 'datetime',
        'dv_sent_to_client_at'      => 'datetime',
        'dv_signed_from_client_at'  => 'datetime',
        'forward_to_account_at'     => 'datetime',
        'claim_settlement_at'       => 'datetime',
        'reverted_at'               => 'datetime',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    // User tracking relationships
    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function deputedBy()
    {
        return $this->belongsTo(User::class, 'deputed_by');
    }

    public function reportSubmittedBy()
    {
        return $this->belongsTo(User::class, 'report_submitted_by');
    }

    public function reportCheckedBy()
    {
        return $this->belongsTo(User::class, 'report_checked_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function dvSentBy()
    {
        return $this->belongsTo(User::class, 'dv_sent_by');
    }

    public function dvSignedUploadedBy()
    {
        return $this->belongsTo(User::class, 'signed_dv_uploaded_by');
    }

    public function forwardedToAccountBy()
    {
        return $this->belongsTo(User::class, 'forwarded_to_account_by');
    }

    // Helper methods to check process status
    public function canProceedToSurveyDeputation(): bool
    {
        return $this->claim_registration && !$this->survey_deputation;
    }

    public function canProceedToReportSubmit(): bool
    {
        return $this->survey_deputation && !$this->report_submitted;
    }

    public function canProceedToReportCheck(): bool
    {
        return $this->report_submitted && !$this->report_checked;
    }

    public function canProceedToClaimApproval(): bool
    {
        return $this->report_checked && !$this->claim_approved;
    }

    public function canProceedToDVSend(): bool
    {
        return $this->claim_approved && !$this->dv_sent_to_client;
    }

    public function canProceedToDVSign(): bool
    {
        return $this->dv_sent_to_client && !$this->dv_signed_from_client;
    }

    public function canProceedToForwardAccount(): bool
    {
        return $this->dv_signed_from_client && !$this->forward_to_account;
    }

    public function canProceedToSettlement(): bool
    {
        return $this->forward_to_account && !$this->claim_settlement;
    }

    // Get current process step name
    public function getCurrentStepAttribute(): string
    {
        if (!$this->claim_registration) return 'Not Started';
        if (!$this->survey_deputation) return 'Awaiting Survey Deputation';
        if (!$this->report_submitted) return 'Awaiting Report Submission';
        if (!$this->report_checked) return 'Awaiting Report Check';
        if (!$this->claim_approved) return 'Awaiting Claim Approval';
        if (!$this->dv_sent_to_client) return 'Awaiting DV Send';
        if (!$this->dv_signed_from_client) return 'Awaiting DV Signature';
        if (!$this->forward_to_account) return 'Awaiting Forward to Account';
        if (!$this->claim_settlement) return 'Awaiting Settlement';
        return 'Completed';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    use HasFactory;

    protected $appends = [
        'report_submitted',
        'report_submitted_at',
        'sub_type',
    ];

    protected $fillable = [
        'client_id',
        'policy_detail_id',
        'claim_type_id',
        'claim_sub_type_id',
        'created_by',
        'insurer',
        'claim_no',
        'sub_type',
        'damage_id',
        'stamp',
        'estimated_loss',
        'loss_reason',
        'remarks',
        'other_loss_reason',
        'deputation_date',
        'deputation_time',
        'policy_pdf',
        'signed_dv_client',
        'withdraw',
        'withdraw_reason',
        'ac',
        'claim_no',
        'claim_type_code',
        'department',
        'class_code',
    ];

    protected $casts = [
        'deputation_date' => 'date',
        'stamp' => 'boolean',
        'withdraw' => 'boolean',
        'estimated_loss' => 'decimal:2'
    ];

    // protected static function booted(): void
    // {
    //     static::created(function (self $claim) {
    //         $claim->status()->firstOrCreate([]);
    //         if (blank($claim->claim_no)) {
    //             $claim->forceFill([
    //                 'claim_no' => 'CLM-' . str_pad((string) $claim->id, 6, '0', STR_PAD_LEFT),
    //             ])->saveQuietly();
    //         }
    //     });
    // }
    public function policyDetail()
    {
        return $this->hasOne(PolicyDetail::class, 'claim_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function vehicleParticulars()
    {
        return $this->hasMany(VehicleParticular::class);
    }

    public function vehicleParticularsByType()
    {
        return $this->hasMany(VehicleParticular::class)
            ->whereIn('vehicle_particulars.id', function ($query) {
                $query->selectRaw('MIN(vp2.id)')
                    ->from('vehicle_particulars as vp2')
                    ->whereColumn('vp2.claim_id', 'vehicle_particulars.claim_id')
                    ->groupBy('vp2.claim_id', 'vp2.type');
            });
    }

    public function claimType()
    {
        return $this->belongsTo(ClaimType::class, 'claim_type_id'); // Specify foreign key
    }

    public function damageType()
    {
        return $this->belongsTo(DamageType::class, 'damage_id');
    }



    public function surveyors()
    {
        return $this->belongsToMany(User::class, 'claim_surveyors', 'claim_id', 'user_id')
            ->withPivot('role', 'deputation_date', 'deputation_time')
            ->withTimestamps()
            ->select('users.id', 'users.name', 'users.surveyor_station') // ← REMOVED 'users.role'
            ->withCasts([
                'deputation_date' => 'date',
            ]);
    }
    /**
     * Backwards-compatible relation name for code that used to rely on
     * a single `assignedSurveyor` relation. We keep it as a many-to-many
     * (pivot) relation so it can be eager-loaded; an accessor below
     * exposes the first pivoted surveyor as a single model for property access.
     */
    public function assignedSurveyor()
    {
        return $this->belongsToMany(User::class, 'claim_surveyors', 'claim_id', 'user_id')
            ->withPivot('role', 'deputation_date', 'deputation_time')
            ->withTimestamps();
    }

    /**
     * Accessor returning a single User model for compatibility with
     * existing code that expects `$claim->assignedSurveyor` to be a model.
     */
    public function getAssignedSurveyorAttribute()
    {
        if ($this->relationLoaded('assignedSurveyor')) {
            return $this->getRelation('assignedSurveyor')->first() ?: null;
        }

        if ($this->relationLoaded('surveyors')) {
            return $this->getRelation('surveyors')->first() ?: null;
        }

        return $this->surveyors()->first();
    }

    public function status()
    {
        return $this->hasOne(ClaimStatus::class);
    }

    public function getReportSubmittedAttribute(): bool
    {
        return (bool) ($this->status?->report_submitted ?? false);
    }

    public function getReportSubmittedAtAttribute()
    {
        return $this->status?->report_submitted_at;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function performaInvoice()
    {
        return $this->hasOne(PerformaInvoice::class);
    }
    public function surveyVisits()
    {
        return $this->hasMany(SurveyVisit::class);
    }
    public function incidentDetail()
    {
        return $this->hasOne(IncidentDetail::class);
    }
    public function executiveSummary()
    {
        return $this->hasOne(ExecutiveSummary::class);
    }
    public function policeReport()
    {
        return $this->hasOne(PoliceReport::class);
    }
    public function enclosure()
    {
        return $this->hasOne(Enclosure::class);
    }
    public function driverLicenses()
    {
        return $this->hasMany(DriverLicense::class);
    }
    public function deputationQuotation()
    {
        return $this->hasOne(DeputationQuotation::class);
    }

    public function lossAssessmentItems()
    {
        return $this->hasMany(LossAssessmentItem::class);
    }

    public function claimSubType()
    {
        return $this->belongsTo(ClaimSubType::class, 'claim_sub_type_id');
    }

    public function getSubTypeAttribute()
    {
        $name = $this->claimSubType?->name;
        if ($name === 'no_claims') {
            return 'no_claim';
        }
        return $name;
    }

    public function setSubTypeAttribute($value)
    {
        if (empty($value)) {
            $value = 'general';
        }

        $mapped = match ($value) {
            'no_claim', 'no_claims' => 'no_claims',
            'knock_for_knock' => 'knock_for_knock',
            'auto_plus' => 'auto_plus',
            default => 'general',
        };

        $subType = ClaimSubType::where('name', $mapped)->first();
        if ($subType) {
            $this->attributes['claim_sub_type_id'] = $subType->id;
        }
    }

    public function getClaimIdAttribute()
    {
        return $this->id;
    }
    public function getTotalAssessedAttribute()
    {
        $summary = $this->lossAssessmentSummary->first();
        return $summary ? (float) $summary->total_assessed : 0.00;
    }
    public function getClaimAttribute()
    {
        return array_merge($this->attributes, [
            'client' => $this->relationLoaded('client') ? $this->client : null,
            'status' => $this->relationLoaded('status') ? $this->status : null,
            'damage_type' => $this->relationLoaded('damageType') ? $this->damageType : null,
        ]);
    }
    public function lossAssessmentSummary()
    {
        return $this->hasMany(LossAssessmentItem::class)
            ->selectRaw('claim_id, type, SUM(claimed_amount) as total_claimed, SUM(assessed_amount) as total_assessed')
            ->groupBy('claim_id', 'type');
    }

    public function uploadedDocuments()
    {
        return $this->hasMany(UploadedDocument::class, 'claim_id')
            ->select(
                'uploaded_documents.id',
                'uploaded_documents.claim_id',
                'uploaded_documents.category',
                'uploaded_documents.original_name',
                'uploaded_documents.document_title',
                'uploaded_documents.file_path',
                'uploaded_documents.file_type',
                'uploaded_documents.image_width',
                'uploaded_documents.image_height',
                'uploaded_documents.uploaded_at'
            );
    }
    private function getAssociatedUser(Claim $claim, string $role): array
    {
        $status = $claim->status;

        $userId = match ($role) {
            'prepared_by'    => $claim->created_by    ?? 1,
            'checked_by'     => $status?->report_checked_by  ?? 6,
            'recommended_by' => $status?->report_submitted_by ?? 7,
            'approved_by'    => $status?->approved_by         ?? 8,
            default          => null,
        };

        if (!$userId) {
            return ['name' => 'N/A', 'date' => 'N/A', 'digital_signature' => null];
        }

        $user = \App\Models\User::find($userId);

        return [
            'name'              => $user?->name ?? 'N/A',
            'date'              => match ($role) {
                'prepared_by'    => $claim->created_at?->format('d/m/Y') ?? 'N/A',
                'checked_by'     => $status?->report_checked_at?->format('d/m/Y') ?? 'N/A',
                'recommended_by' => $status?->report_submitted_at?->format('d/m/Y') ?? 'N/A',
                'approved_by'    => $status?->claim_approved_at?->format('d/m/Y') ?? 'N/A',
                default          => 'N/A',
            },
            'digital_signature' => $user?->digital_signature
                ? asset('storage/' . $user->digital_signature)
                : null,
        ];
    }

    /**
     * Scope a query to only include claims visible to the given user based on their role.
     */
    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query;
        }

        if ($user->hasAnyRole(['super_admin', 'admin', 'branch_office', 'accountant', 'checker', 'verifier', 'approver'])) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhereHas('surveyors', function ($sq) use ($user) {
                    $sq->where('user_id', $user->id);
                });
        });
    }
}

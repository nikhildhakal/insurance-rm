<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Policy;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
        'surveyor_id',
        'c_name',
        'code',
        'c_address',
        'c_phone',
        'email',
        'kyc_status',
        'active_status',
        'customer_status',
        'kyc_verified_at',
    ];

    protected $casts = [
        'kyc_verified_at' => 'datetime',
    ];

    protected $appends = [
        'vehicle_particulars_by_type',
        'driver_licenses_by_type',
        'deputation_quotation',
        'permanentAddressEn',
        'permanentAddressNp',
    ];

    public const PROVINCE_OPTIONS = [
        1 => ['en' => 'Province 1', 'np' => 'कोशी प्रदेश'],
        2 => ['en' => 'Madhesh', 'np' => 'मधेश प्रदेश'],
        3 => ['en' => 'Bagmati', 'np' => 'बागमती प्रदेश'],
        4 => ['en' => 'Gandaki', 'np' => 'गण्डकी प्रदेश'],
        5 => ['en' => 'Lumbini', 'np' => 'लुम्बिनी प्रदेश'],
        6 => ['en' => 'Karnali', 'np' => 'कर्णाली प्रदेश'],
        7 => ['en' => 'Sudurpashchim', 'np' => 'सुदूरपश्चिम प्रदेश'],
    ];

     public static function getProvinceName(int $id, string $lang = 'np'): ?string
    {
        return self::PROVINCE_OPTIONS[$id][$lang] ?? null;
    }

    // For Nepali Address
    public function getPermanentAddressNpAttribute(): ?string
    {
        return $this->formatAddress('np');
    }

    // For English Address
    public function getPermanentAddressEnAttribute(): ?string
    {
        return $this->formatAddress('en');
    }

    // Private helper method
    private function formatAddress(string $lang = 'np'): ?string
    {
        $kyc = $this->kycDetail;

        if (!$kyc) {
            return null;
        }

        $localLevel = $kyc->localLevel;
        $fields = [
            'house_no' => $lang === 'np' ? 'घर नं.' : 'House No.',
            'tole' => $lang === 'np' ? ($kyc->tole_np ?: $kyc->tole) : $kyc->tole,
            'ward_no' => $lang === 'np' ? 'वडा नं.' : 'Ward No.',
            'local_level' => implode(' ', array_filter([
                $lang === 'np' ? $localLevel?->nepali_name : $localLevel?->name,
                $lang === 'np' ? $localLevel?->type_np : $localLevel?->type,
            ], fn ($part) => $part !== null && $part !== '')),
            'district' => $lang === 'np' ? $kyc->district->nepali_name ?? null : $kyc->district->name ?? null,
            'province' => $lang === 'np' ? $kyc->province->nepali_name ?? null : $kyc->province->name ?? null,
        ];

        $provinceName = self::PROVINCE_OPTIONS[$kyc->province_id][$lang] ?? null;

        $parts = array_filter([
            $kyc->house_no ? $fields['house_no'] . ' ' . $kyc->house_no : null,
            $fields['tole'],
            $kyc->ward_no ? $fields['ward_no'] . ' ' . $kyc->ward_no : null,
            $fields['local_level'],
            $fields['district'],
            $provinceName,
        ], fn ($part) => $part !== null && $part !== '');

        return !empty($parts) ? implode(', ', $parts) : null;
    }

    // Who created this client
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function surveyor()
    {
        return $this->belongsTo(User::class, 'surveyor_id');
    }

    public function surveyors()
    {
        return $this->surveyor();
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function policies()
    {
        return $this->hasMany(Policy::class)
            ->whereNotNull('product_id')
            ->whereNotIn('document_type', ['inward', '51', '52', '53', '54', '55', '56']);
    }

    public function noClaims()
    {
        return $this->hasMany(Claim::class)->whereIn('claim_sub_type_id', function ($query) {
            $query->select('id')->from('claim_sub_types')->where('name', 'no_claims');
        });
    }

    public function documents()
    {
        return $this->hasManyThrough(UploadedDocument::class, Claim::class, 'client_id', 'claim_id', 'id', 'id');
    }

    public function lossAssessmentItems()
    {
        return $this->hasManyThrough(LossAssessmentItem::class, Claim::class)
            ->select([
                'loss_assessment_items.*',
                'claims.client_id', // laravel_through_key — needed by Eloquent
            ]);
    }

    public function lossAssessmentSummary()
    {
        return $this->hasManyThrough(LossAssessmentItem::class, Claim::class)
            ->selectRaw('
            loss_assessment_items.claim_id,
            loss_assessment_items.type,
            SUM(loss_assessment_items.claimed_amount) as total_claimed,
            SUM(loss_assessment_items.assessed_amount) as total_assessed,
            claims.client_id
        ')
            ->groupBy(
                'loss_assessment_items.claim_id',
                'loss_assessment_items.type',
                'claims.client_id' // ← fixes ONLY_FULL_GROUP_BY
            );
    }
    public function latestClaim()
    {
        return $this->hasOne(Claim::class)->with('damageType')->latestOfMany();
    }

    public function enclosures()
    {
        return $this->hasOneThrough(Enclosure::class, Claim::class, 'client_id', 'claim_id', 'id', 'id');
    }

    public function executiveSummary()
    {
        return $this->hasOne(ExecutiveSummary::class);
    }

    public function vehicleParticulars()
    {
        return $this->hasManyThrough(VehicleParticular::class, Claim::class, 'client_id', 'claim_id', 'id', 'id');
    }

    public function driverLicenses()
    {
        return $this->hasManyThrough(DriverLicense::class, Claim::class, 'client_id', 'claim_id', 'id', 'id');
    }

    public function vehicleParticularsByType()
    {
        return $this->hasManyThrough(VehicleParticular::class, Claim::class, 'client_id', 'claim_id', 'id', 'id')
            ->orderBy('vehicle_particulars.type')
            ->orderBy('vehicle_particulars.id');
    }

    public function driverLicensesByType()
    {
        return $this->hasManyThrough(DriverLicense::class, Claim::class, 'client_id', 'claim_id', 'id', 'id')
            ->whereIn('driver_licenses.id', function ($query) {
                $query->selectRaw('MIN(dl2.id)')
                    ->from('driver_licenses as dl2')
                    ->whereColumn('dl2.claim_id', 'driver_licenses.claim_id')
                    ->groupBy('dl2.claim_id', 'dl2.type');
            });
    }

    public function uploadedDocuments()
    {
        $ordering = ['performa_invoice', 'policy', 'claim_form', 'police_report', 'muchulka', 'quotation', 'driver_license', 'bill_book', 'miscellaneous'];

        return $this->hasManyThrough(UploadedDocument::class, Claim::class, 'client_id', 'claim_id', 'id', 'id')->orderByRaw(
            'FIELD(category, ' . implode(',', array_fill(0, count($ordering), '?')) . '), uploaded_documents.id ASC',
            $ordering
        );
    }

    public function uploadedPhotos()
    {

        return $this->hasManyThrough(UploadedPhoto::class, Claim::class)
            ->orderBy('uploaded_photos.id', 'asc');
    }

    public function kycDetail()
    {
        return $this->hasOne(ClientKycDetail::class);
    }

    public function familyDetail()
    {
        return $this->hasOne(ClientFamilyDetail::class);
    }

    public function companyDetail()
    {
        return $this->hasOne(ClientCompanyDetail::class);
    }

    public function branches()
    {
        return $this->hasMany(ClientBranch::class);
    }

    public function directors()
    {
        return $this->hasMany(ClientDirector::class);
    }

    public function signatories()
    {
        return $this->hasMany(ClientSignatory::class);
    }

    public function riskFactors()
    {
        return $this->belongsToMany(LookupValue::class, 'client_risk_factor');
    }

    public function addresses()
    {
        return $this->morphMany(ClientAddress::class, 'addressable');
    }

    public function deputationQuotation()
    {
        return $this->hasOneThrough(DeputationQuotation::class, Claim::class, 'client_id', 'claim_id', 'id', 'id')
            ->with(['entries' => function ($query) {
                $query->with('workshop');
            }]);
    }

    public function policyDetails()
    {
        return $this->hasManyThrough(PolicyDetail::class, Claim::class, 'client_id', 'claim_id', 'id', 'id');
    }

    public function getVehicleParticularsByTypeAttribute()
    {
        return $this->relationLoaded('vehicleParticularsByType')
            ? $this->getRelation('vehicleParticularsByType')
            : [];
    }

    public function getDriverLicensesByTypeAttribute()
    {
        return $this->relationLoaded('driverLicensesByType')
            ? $this->getRelation('driverLicensesByType')
            : [];
    }

    public function getDeputationQuotationAttribute()
    {
        return $this->relationLoaded('deputationQuotation')
            ? $this->getRelation('deputationQuotation')
            : null;
    }
    public function kycDocument()
    {
        return $this->hasOne(ClientKycDocument::class);
    }

    /** Ledger lines tagged to this party. */
    public function ledgerTransactions()
    {
        return $this->morphMany(\App\Models\Account\Transaction::class, 'party');
    }
}

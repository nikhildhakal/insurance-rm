<?php

namespace App\Models;

use Database\Factories\UserFactory;
use GuzzleHttp\Client;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Str;

class User extends Authenticatable implements CanResetPasswordContract
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, CanResetPassword, HasRoles;

    protected $with = ['profile', 'surveyorProfile'];

    private const PROFILE_ATTRIBUTES = [
        'nepali_name', 'honour', 'code', 'phone', 'passport_citizenship',
        'company_name', 'branch_code', 'location', 'address', 'designation',
        'contact_person', 'logo', 'license_no', 'agent_registration_no',
        'agent_marketing_code', 'vat_pan_no', 'digital_stamp',
        'digital_signature', 'agency_profile', 'technician_profile',
    ];

    private const SURVEYOR_PROFILE_ATTRIBUTES = [
        'expertise', 'class', 'surveyor_type', 'registration_type',
        'surveyor_station', 'district_id', 'municipality_id', 'ward_no',
        'street', 'education_degree',
    ];

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            // Keep the new profile tables synchronized during the compatibility phase.
            if (!Schema::hasTable('user_profiles')) {
                return;
            }

            $profileFields = [
                'nepali_name', 'honour', 'code', 'phone', 'passport_citizenship',
                'company_name', 'branch_code', 'location', 'address', 'designation',
                'contact_person', 'logo', 'license_no', 'agent_registration_no',
                'agent_marketing_code', 'vat_pan_no', 'digital_stamp',
                'digital_signature', 'agency_profile', 'technician_profile',
            ];
            $surveyorFields = [
                'expertise', 'class', 'surveyor_type', 'registration_type',
                'surveyor_station', 'district_id', 'municipality_id', 'ward_no',
                'street', 'education_degree',
            ];

            $attributes = $user->getAttributes();
            $profile = array_intersect_key($attributes, array_flip($profileFields));
            $surveyorProfile = array_intersect_key($attributes, array_flip($surveyorFields));

            if ($profile) {
                $user->profile()->updateOrCreate([], $profile);
            }

            if ($surveyorProfile && Schema::hasTable('surveyor_profiles')) {
                $user->surveyorProfile()->updateOrCreate([], $surveyorProfile);
            }
        });
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if (in_array($key, self::PROFILE_ATTRIBUTES, true)) {
            return $this->profile?->getAttribute($key) ?? $value;
        }

        if (in_array($key, self::SURVEYOR_PROFILE_ATTRIBUTES, true)) {
            return $this->surveyorProfile?->getAttribute($key) ?? $value;
        }

        return $value;
    }

    #need toclean it
    protected $fillable = [
        'name',
        'nepali_name',
        'honour',
        'email',
        'email_verified_at',
        'password',
        'registration_status',
        'approval_limit',
        'branch_id',
        'company_name',
        'branch_code',
        'location',
        'address',
        'designation',
        'contact_person',
        'phone',
        'logo',
        'profile_photo',
        'created_by',
        'approved_at',
        'approved_by',
        'license_no',
        'agent_registration_no',
        'agent_marketing_code',
        'vat_pan_no',
        'class',
        'surveyor_type',
        'registration_type',
        'surveyor_station',
        'district_id',
        'municipality_id',
        'ward_no',
        'street',
        'digital_signature',
        'digital_stamp',
        'education_degree',
        'expertise',
        'code',
        'passport_citizenship',
        'agency_profile',
        'technician_profile',
        'disabled',
    ];
    protected $hidden = [
        'password',
        'remember_token',
        'profile',
        'surveyorProfile',
        'surveyor_profile',
    ];

    protected $appends = [
        'profile_photo_url',
        'digital_signature_url',
        'digital_stamp_url',
    ];

    public function scopeSurveyors($query)
    {
        return $query->whereHas('roles', fn($q) => $q->where('name', 'surveyor'));
    }

    public function scopeInhousesurveyors($query)
    {
        return $query->whereHas('roles', fn($q) => $q->where('name', 'in_house_surveyor'));
    }

    public function scopeAdmins($query)
    {
        return $query->whereHas('roles', fn($q) => $q->where('name', 'admin'));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'expertise' => 'array',
            'agency_profile' => 'array',
            'technician_profile' => 'array',
            'disabled' => 'boolean',
        ];
    }

    /** Policies this agent user earns commission on (approval snapshot). */
    public function agentPolicies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Policy::class, 'agent_id');
    }

    /** Ledger lines tagged to this user as a party (agent commission payable). */
    public function ledgerTransactions(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(\App\Models\Account\Transaction::class, 'party');
    }

    /** Agency type from Agents → Type of Agency: institutional / natural_person. */
    public function agencyType(): ?string
    {
        $profile = $this->agency_profile;
        if (is_string($profile)) {
            $profile = json_decode($profile, true);
        }

        return is_array($profile) ? ($profile['agency_type'] ?? null) ?: null : null;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function surveyorProfile(): HasOne
    {
        return $this->hasOne(SurveyorProfile::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Branch this user is limited to; null means all branches. */
    public function pinnedBranchId(): ?int
    {
        return $this->branch_id && !$this->hasRole('super_admin') ? (int) $this->branch_id : null;
    }

    /** HR employee record; shares this user's id (employees.id == users.id). */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'id');
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->resolveStoredFileUrl($this->getAttributes()['profile_photo'] ?? null);
    }

    public function getDigitalSignatureUrlAttribute(): ?string
    {
        return $this->resolveStoredFileUrl($this->digital_signature);
    }

    public function getDigitalStampUrlAttribute(): ?string
    {
        return $this->resolveStoredFileUrl($this->digital_stamp);
    }

    private function resolveStoredFileUrl(?string $path): ?string
    {
        if (!$path) return null;

        if (Str::startsWith($path, ['http://', 'https://'])) return $path;

        $cleanPath = Str::startsWith($path, 'storage/')
            ? substr($path, 8)
            : ltrim($path, '/');

        return Storage::disk('public')->url($cleanPath);  // ✅ uses APP_URL
    }

    // Clients assigned to this surveyor
    public function clients()
    {
        return $this->hasMany(Client::class, 'surveyor_id');
    }

    // Claims assigned to this surveyor — use pivot-based relation for compatibility
    public function assignedClaims()
    {
        return $this->surveyorClaims();
    }
    // ADD THIS — new many-to-many
    public function surveyorClaims()
    {
        return $this->belongsToMany(Claim::class, 'claim_surveyors', 'user_id', 'claim_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    // Claims created by this user
    public function createdClaims()
    {
        return $this->hasMany(Claim::class, 'created_by');
    }
    // Clients created by this user
    public function createdClients()
    {
        return $this->hasMany(Client::class, 'created_by');
    }

    public function taxInvoicePrintHistories(): HasMany
    {
        return $this->hasMany(TaxInvoicePrintHistory::class, 'printed_by');
    }

    public function surveyorDocuments(): HasMany
    {
        return $this->hasMany(SurveyorDocument::class);
    }
    protected function role(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn() => $this->getRoleNames()->first(),
        );
    }
}

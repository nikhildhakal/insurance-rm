<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleParticular extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'type',
        'vehicle_number',
        'manufactured_year',
        'registered_date',
        'owner_name',
        'ac',
        'manufacturing_company',
        'make_model',
        'chassis_no',
        'engine_no',
        'no_of_cylinders',
        'loading_capacity',
        'horsepower',
        'use',
        'condition',
        'regd_validity',
        'remarks',
    ];

    protected $casts = [
        'registered_date' => 'date',
        'regd_validity' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function getAcAttribute($value): ?string
    {
        return self::normalizeAcValue($value);
    }

    public function setAcAttribute($value): void
    {
        $this->attributes['ac'] = self::normalizeAcValue($value);
    }

    public static function normalizeAcValue($value): ?string
    {
        if (is_bool($value) || is_numeric($value)) {
            return null;
        }

        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        if ($normalized === '' || in_array($normalized, ['0', '1', 'true', 'false', 'yes', 'no', 'y', 'n', 'ac', 'n/a', 'na', 'none'], true)) {
            return null;
        }

        return trim((string) $value);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyorProfile extends Model
{
    protected $fillable = [
        'user_id', 'expertise', 'class', 'surveyor_type', 'registration_type',
        'surveyor_station', 'district_id', 'municipality_id', 'ward_no', 'street',
        'education_degree',
    ];

    protected function casts(): array
    {
        return [
            'expertise' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

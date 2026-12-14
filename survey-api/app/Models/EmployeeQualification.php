<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An education entry for an employee, optionally tagged with a language and a skill.
 */
class EmployeeQualification extends Model
{
    protected $fillable = [
        'employee_id', 'education_level_id', 'institution_name',
        'from_date', 'to_date', 'language_id', 'skill_id', 'description',
    ];

    protected $casts = [
        'from_date' => 'date:Y-m-d',
        'to_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(QualificationEducationLevel::class, 'education_level_id');
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(QualificationLanguage::class, 'language_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(QualificationSkill::class, 'skill_id');
    }
}

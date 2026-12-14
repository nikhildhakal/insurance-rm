<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QualificationSkill extends Model
{
    protected $fillable = ['name'];

    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class, 'skill_id');
    }
}

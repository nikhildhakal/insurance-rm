<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QualificationLanguage extends Model
{
    protected $fillable = ['name'];

    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class, 'language_id');
    }
}

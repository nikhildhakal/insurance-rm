<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalSubLossType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'display_name', 'damage_id'];

    public function damageType()
    {
        return $this->belongsTo(DamageType::class, 'damage_id');
    }
}

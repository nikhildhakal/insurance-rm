<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalData extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'damage_id',
        'sub_loss_type_id',
        'main_loss_id',
        'amount',
        'notes',
        'hospital_name',
        'patient_name',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function damageType()
    {
        return $this->belongsTo(DamageType::class, 'damage_id');
    }

    public function subLossType()
    {
        return $this->belongsTo(MedicalSubLossType::class, 'sub_loss_type_id');
    }

    public function mainLoss()
    {
        return $this->belongsTo(MedicalMainLoss::class, 'main_loss_id');
    }
}

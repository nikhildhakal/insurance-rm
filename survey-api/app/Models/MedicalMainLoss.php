<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalMainLoss extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'display_name', 'damage_id', 'sub_loss_type_id'];

    public function damageType(): BelongsTo
    {
        return $this->belongsTo(DamageType::class, 'damage_id');
    }

    public function subLossType(): BelongsTo
    {
        return $this->belongsTo(MedicalSubLossType::class, 'sub_loss_type_id');
    }
}

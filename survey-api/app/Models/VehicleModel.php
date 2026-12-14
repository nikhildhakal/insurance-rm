<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleModel extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'name', 'year'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function workshopRecords(): HasMany
    {
        return $this->hasMany(WorkshopRecord::class, 'model_id');
    }
}

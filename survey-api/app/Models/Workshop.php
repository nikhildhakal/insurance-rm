<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workshop extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'type', 'location', 'vat_pan_no', 'vat_pan_verified'];
    public function records(): HasMany
    {
        return $this->hasMany(WorkshopRecord::class);
    }
}

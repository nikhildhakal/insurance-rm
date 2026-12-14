<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClaimSubType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'display_name', 'description', 'is_active'];

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }
}

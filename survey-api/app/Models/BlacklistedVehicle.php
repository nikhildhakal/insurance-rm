<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlacklistedVehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_number',
        'reason',
        'blacklisted_by',
        'blacklisted_at',
    ];

    protected $casts = [
        'blacklisted_at' => 'datetime',
    ];

    public function blacklistedBy()
    {
        return $this->belongsTo(User::class, 'blacklisted_by');
    }
}

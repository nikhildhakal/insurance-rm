<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An office IP address from which employees are allowed to clock in.
 */
class IpSetting extends Model
{
    protected $fillable = ['name', 'ip_address'];

    public static function allows(?string $ip): bool
    {
        return $ip !== null && static::where('ip_address', $ip)->exists();
    }
}

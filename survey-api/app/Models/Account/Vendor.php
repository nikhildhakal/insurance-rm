<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'vendor_id',
        'name',
        'address',
        'pan_no',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

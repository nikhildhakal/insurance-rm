<?php

namespace App\Models;

use App\Models\Account\BankAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bank extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bank_name', 'code', 'bank_name_np', 'address', 'address_np', 'phone', 'email', 'type',
    ];
}

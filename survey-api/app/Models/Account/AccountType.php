<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AccountType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status'
    ];

    public function accountSubTypes()
    {
        return $this->hasMany(AccountSubType::class);
    }
}

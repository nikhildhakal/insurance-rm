<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientBranch extends Model
{
    protected $fillable = [
        'client_id', 'branch_code', 'branch_name_en', 'branch_name_np',
        'branch_address', 'branch_address_np', 'phone', 'email',
        'latitude', 'longitude', 'location_name',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}

<?php

namespace App\Models\Legacy;

use Illuminate\Database\Eloquent\Model;

class LegacyCompanyData extends Model
{
    protected $table      = 'company_data_backup';    // your OLD table
    protected $primaryKey = 'id';
    public    $timestamps = false;
}

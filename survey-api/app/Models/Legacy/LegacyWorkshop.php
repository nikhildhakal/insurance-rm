<?php

namespace App\Models\Legacy;

use Illuminate\Database\Eloquent\Model;

class LegacyWorkshop extends Model
{
    protected $table      = 'workshops_backup';       // your OLD table
    protected $primaryKey = 'id';
    public    $timestamps = false;

    // no fillable needed — read-only
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends \Spatie\Permission\Models\Role
{
    use HasFactory;

    protected $fillable = ['name', 'guard_name', 'display_name', 'description'];
    public function assignableRoles()
    {
        return $this->belongsToMany(
            Role::class,
            'role_assignable',
            'role_id',
            'assignable_role_id'
        );
    }
}

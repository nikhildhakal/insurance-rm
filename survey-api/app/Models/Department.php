<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Department extends Model
{
    use \App\Models\Concerns\HasSyncKey;

    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'name_np',
        'is_enabled',
        'remarks',
        'enabled_disabled_by',
        'default_policy_form_fields',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'default_policy_form_fields' => 'array',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function enabledDisabledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_disabled_by');
    }
}

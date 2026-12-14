<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use \App\Models\Concerns\HasSyncKey;

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'department_name',
        'department_id',
        'department_code',
        'product_code',
        'department_name_np',
        'short_form',
        'product_name',
        'product_name_np',
        'is_enabled',
        'remarks',
        'enabled_disabled_by',
        'policy_form_fields',
        'schedule_settings',
        'summary_settings',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'policy_form_fields' => 'array',
        'schedule_settings' => 'array',
        'summary_settings' => 'array',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function enabledDisabledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_disabled_by');
    }

    public function rateRules()
    {
        return $this->hasMany(PolicyRateRule::class);
    }
}

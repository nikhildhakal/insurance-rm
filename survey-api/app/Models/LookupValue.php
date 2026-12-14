<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupValue extends Model
{
    use \App\Models\Concerns\HasSyncKey;

    protected $fillable = ['lookup_type_id', 'value_en', 'code', 'value_np', 'sort_order', 'applies_to', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'applies_to' => 'array',
    ];

    public function type()
    {
        return $this->belongsTo(LookupType::class, 'lookup_type_id');
    }
}

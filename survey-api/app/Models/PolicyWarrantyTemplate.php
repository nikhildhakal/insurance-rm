<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyWarrantyTemplate extends Model
{
    use \App\Models\Concerns\HasSyncKey;

    protected $fillable = ['field_key', 'language', 'label', 'text', 'department_id', 'product_id', 'created_by'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

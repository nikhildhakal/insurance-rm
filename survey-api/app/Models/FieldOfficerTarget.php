<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldOfficerTarget extends Model
{
    protected $fillable = ['field_officer_id', 'fiscal_year', 'targets', 'updated_by'];
    protected $casts = ['targets' => 'array'];
    public function fieldOfficer(): BelongsTo { return $this->belongsTo(FieldOfficer::class); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
}

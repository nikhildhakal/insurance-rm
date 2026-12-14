<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quarter extends Model
{
    protected $fillable = ['fiscal_year_id', 'quarter', 'start_date', 'start_date_bs', 'end_date', 'end_date_bs', 'updated_by'];
    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];
    public function fiscalYear(): BelongsTo { return $this->belongsTo(FiscalYear::class); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxInvoicePrintHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['policy_id', 'printed_by', 'printed_at'];

    protected function casts(): array
    {
        return ['printed_at' => 'datetime'];
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function printedBy()
    {
        return $this->belongsTo(User::class, 'printed_by');
    }
}

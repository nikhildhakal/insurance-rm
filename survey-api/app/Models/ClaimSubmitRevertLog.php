<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClaimSubmitRevertLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'submitted_by',
        'submitted_by_role',
        'submitted_at',
        'reverted_at',
        'reverted_reason',
        'report_pdf_path',
        'annex_pdf_path',
        'photos_pdf_path',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reverted_at' => 'datetime',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}

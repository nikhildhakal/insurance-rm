<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UploadedDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'category',
        'original_name',
        'document_title',
        'file_path',
        'receipt_upload',
        'receipt_remark',
        'receipt_uploaded_date',
        'file_type',
        'file_size',
        'image_width',
        'image_height',
        'uploaded_at',
        'tamper_checked',
        'tamper_detected',
        'tamper_reasons',
        'exif_data',
        'tamper_checked_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'receipt_uploaded_date' => 'date',
        'file_size' => 'integer',
        'image_width' => 'integer',
        'image_height' => 'integer',
        'deleted_at'  => 'datetime',
        'tamper_checked'    => 'boolean',
        'tamper_detected'   => 'boolean',
        'tamper_reasons'    => 'array',
        'exif_data'         => 'array',
        'tamper_checked_at' => 'datetime',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class, 'claim_id');
    }
}

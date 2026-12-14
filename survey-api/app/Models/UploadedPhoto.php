<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UploadedPhoto extends Model
{
    protected $fillable = [
        'claim_id',
        'original_name',
        'file_path',
        'bill_no',
    ];

    protected $casts = [];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class, 'claim_id');
    }

    public function photoMetadata(): HasOne
    {
        return $this->hasOne(PhotoMetadata::class);
    }

    public function prediction(): HasOne
    {
        return $this->hasOne(PhotoPrediction::class, 'photo_id');
    }
}

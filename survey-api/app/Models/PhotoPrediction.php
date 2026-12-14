<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoPrediction extends Model
{
    protected $fillable = [
        'photo_id',
        'label',
        'confidence',
        'processed_image_path',
        'raw_response',
        'status',
        'error_message',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'confidence' => 'float',
    ];

    public function photo()
    {
        return $this->belongsTo(UploadedPhoto::class, 'photo_id');
    }
}

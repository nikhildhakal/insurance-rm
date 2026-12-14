<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoMetadata extends Model
{
    protected $fillable = [
        'uploaded_photo_id',
        'original_name',
        'file_path',
        'file_type',
        'file_size',
        'image_width',
        'image_height',
        'sort_order',
        'uploaded_at',
        'captured_at',
        'latitude',
        'longitude',
        'location_accuracy',
        'place_name',
        'sha256',
        'taken_at',
      
        'camera_make',
        'camera_model',
        'software',
        'ai_flagged',
        'duplicate_of',
        'raw_exif',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'captured_at' => 'datetime',
        'taken_at'    => 'datetime',
        'file_size'   => 'integer',
        'image_width' => 'integer',
        'image_height' => 'integer',
        'latitude'    => 'decimal:7',
        'longitude'   => 'decimal:7',
        'location_accuracy' => 'decimal:2',
        'ai_flagged'  => 'boolean',
        'raw_exif'    => 'array',
    ];

    public function uploadedPhoto(): BelongsTo
    {
        return $this->belongsTo(UploadedPhoto::class);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(UploadedPhoto::class, 'duplicate_of');
    }
}

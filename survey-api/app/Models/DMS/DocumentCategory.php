<?php

namespace App\Models\DMS;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DocumentCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'name',
        'description',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $documentCategory): void {
            if (blank($documentCategory->public_id)) {
                $documentCategory->public_id = (string) Str::uuid();
            }
        });
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'category_id');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}

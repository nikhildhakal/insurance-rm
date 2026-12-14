<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SiteSetting extends Model
{
    protected $appends = [
        'value',
    ];

    protected $fillable = [
        'key',
        'name',
        'type',
        'section',
        'display_order',
        'value_text',
        'value_number',
        'value_boolean',
        'value_photo',
        'value_fiscal_year',
    ];

    protected $casts = [
        'value_number' => 'decimal:6',
        'value_boolean' => 'boolean',
        'display_order' => 'integer',
    ];

    public static function getValue($key, $fallback = null)
    {
        $setting = self::where('key', $key)->first();

        return $setting?->value ?? $fallback;
    }

    /** Values for several keys in one query, as key => value (null when the key is missing). */
    public static function getValues(array $keys): array
    {
        $settings = self::whereIn('key', $keys)->get()->keyBy('key');

        return collect($keys)->mapWithKeys(fn ($key) => [$key => $settings->get($key)?->value])->all();
    }

    public function getValueAttribute(): mixed
    {
        return match ($this->type) {
            'number', 'percentage' => $this->value_number !== null ? (float) $this->value_number : null,
            'boolean' => $this->value_boolean,
            'photo' => $this->resolvePhotoValue(),
            'fiscal_year' => $this->value_fiscal_year,
            default => $this->value_text,
        };
    }

    private function resolvePhotoValue(): ?string
    {
        if (empty($this->value_photo)) {
            return null;
        }

        if (Str::startsWith($this->value_photo, ['http://', 'https://', '/'])) {
            return $this->value_photo;
        }

        return config('app.url').'/storage/'.$this->value_photo;
    }
}

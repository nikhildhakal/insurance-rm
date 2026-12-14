<?php

namespace App\Support;

/**
 * Normalizes a policy's `warranties` value (warranty / general / risk template text).
 *
 * Stored values may be JSON text, JSON text encoded more than once, or an object that
 * picked up one numeric key per character ("0" => "[", "1" => "]", ...) after a raw JSON
 * string was spread into it on the frontend. Those numeric keys are never real warranty
 * fields, so they are dropped.
 */
class PolicyWarranties
{
    public static function normalize(mixed $value): array
    {
        // Unwrap JSON text, including text that was encoded more than once.
        for ($depth = 0; is_string($value) && $depth < 10; $depth++) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [];
            }
            $value = $decoded;
        }

        if (is_object($value)) {
            $value = (array) $value;
        }
        if (! is_array($value)) {
            return [];
        }

        return array_filter($value, fn ($key) => ! is_int($key) && ! ctype_digit((string) $key), ARRAY_FILTER_USE_KEY);
    }

    public static function needsRepair(?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }

        return json_encode(self::normalize($stored)) !== $stored;
    }
}

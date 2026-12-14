<?php

namespace App\Support;

use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class SyncKey
{
    private const NS = '6f1c2a54-9d3e-4b7a-8c15-2e0a7b4d91f3';

    public static function from(string $name): string
    {
        return Uuid::uuid5(self::NS, mb_strtolower(trim($name)))->toString();
    }

    public static function random(): string
    {
        return (string) Str::uuid();
    }
}

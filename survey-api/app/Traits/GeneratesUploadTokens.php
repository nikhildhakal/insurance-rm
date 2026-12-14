<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

trait GeneratesUploadTokens
{
    public function generateUploadToken($clientId)
    {
        $token = \Str::random(32);
        Cache::put("upload_token_{$token}", [
            'client_id' => $clientId,
            'claim_id' => $this->claim->id ?? null,
        ], Carbon::now()->addDays(7));

        return $token;
    }
}

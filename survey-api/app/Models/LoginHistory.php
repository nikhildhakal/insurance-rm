<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LoginHistory extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class)->select('id', 'name', 'email'); }

    public static function record(string $event, Request $request, ?int $userId = null, ?string $email = null): void
    {
        try {
            $ip = $request->ip();
            $private = !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            static::create([
                'user_id' => $userId,
                'email' => $email,
                'event' => $event,
                'ip_address' => $ip,
                'location' => $private ? 'Local network' : ($request->header('CF-IPCountry') ?: null),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

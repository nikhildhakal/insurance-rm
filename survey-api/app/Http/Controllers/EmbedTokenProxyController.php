<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmbedTokenProxyController extends Controller
{
    private const SCOPE_PERMISSIONS = [
        'stocks-of-the-day' => 'view pms stocks of the day',
        'vpoc-buy' => 'view pms vpoc analysis',
        'admin-trading' => 'view pms admin trading',
        'backtest-trend' => 'view pms backtest trend',
        'backtest-trend-accuracy' => 'view pms backtest trend',
        'price-volume-short' => 'view pms price volume short',
        'recurring-high-low-signal-history' => 'view pms recurring high low history',
    ];

    public function stocksOfTheDayToken(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401, 'Unauthenticated.');

        $permission = self::SCOPE_PERMISSIONS[(string) $request->input('scope')] ?? null;

        abort_unless(
            $user->hasRole('super_admin') || ($permission && $user->checkPermissionTo($permission, 'sanctum')),
            403,
            'You do not have access to this PMS page.',
        );

        $timestamp = (string) time();
        $nonce = Str::random(32);
        $origin = (string) config('services.laganisutra_embed.signing_origin');
        $path = '/api/embed/token';

        $body = [
            'requesting_user_id' => (string) $user->id,
            'requesting_user_role' => $user->role,
        ];
        $bodyJson = json_encode($body, JSON_UNESCAPED_SLASHES);
        $bodyHash = hash('sha256', $bodyJson);

        $message = "{$timestamp}:{$origin}:{$path}:{$nonce}:{$bodyHash}";
        $signature = hash_hmac('sha256', $message, (string) config('services.laganisutra_embed.signing_secret'));

        $response = Http::withHeaders([
            'X-Signature' => $signature,
            'X-Timestamp' => $timestamp,
            'X-Origin-App' => $origin,
            'X-Nonce' => $nonce,
            'Content-Type' => 'application/json',
        ])->withBody($bodyJson, 'application/json')
            ->post((string) config('services.laganisutra_embed.token_url'));

        Log::info('Embed token proxy: raw laganisutra response', [
            'status' => $response->status(),
            'raw_body' => $response->body(),
        ]);

        if (! $response->successful()) {
            Log::error('Embed token proxy: laganisutra returned non-2xx', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return response()->json([
                'message' => 'Embed token issuance failed',
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ], 502);
        }

        return response()->json($response->json());
    }
}

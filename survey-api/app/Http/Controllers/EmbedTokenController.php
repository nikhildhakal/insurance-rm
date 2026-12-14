<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmbedTokenProxyController extends Controller
{
    public function stocksOfTheDayToken(Request $request)
    {
        $user = Auth::guard('sanctum')->user() ?? Auth::guard('web')->user();
        abort_unless($user, 401, 'Unauthenticated.');

        if (($user->role ?? null) !== 'super_admin') {
            abort(403, 'Only super_admin can access this embed.');
        }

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

        try {
            $response = Http::withHeaders([
                'X-Signature' => $signature,
                'X-Timestamp' => $timestamp,
                'X-Origin-App' => $origin,
                'X-Nonce' => $nonce,
                'Content-Type' => 'application/json',
            ])->timeout(5)->connectTimeout(3)
                ->withBody($bodyJson, 'application/json')
                ->post((string) config('services.laganisutra_embed.token_url'));
        } catch (\Throwable $e) {
            Log::error('Embed token proxy: request to laganisutra threw an exception', [
                'exception_class' => get_class($e),
                'message' => $e->getMessage(),
                'url' => config('services.laganisutra_embed.token_url'),
            ]);

            return response()->json([
                'message' => 'Embed token request failed',
                'error' => $e->getMessage(),
            ], 502);
        }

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

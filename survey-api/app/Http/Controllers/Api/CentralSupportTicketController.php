<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Notifications\SupportTicketResolvedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CentralSupportTicketController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Only sync if user is authenticated
            $this->syncPendingTicketsFromSupport($user->id);

            $tickets = SupportTicket::query()
                ->where('user_id', $user->id)
                ->latest()
                ->get()
                ->map(function (SupportTicket $ticket) {
                    try {
                        $hasScreenshot = $this->ticketHasScreenshot($ticket);
                        return [
                            'id' => $ticket->id,
                            'ticket_number' => $ticket->ticket_number ?? null,
                            'issue_type' => $ticket->issue_type ?? null,
                            'subject' => $ticket->subject ?? null,
                            'description' => $ticket->description ?? null,
                            'screenshot_url' => $hasScreenshot ? url('/api/support-tickets/' . $ticket->id . '/screenshot') : null,
                            'status' => $ticket->status ?? null,
                            'resolved_at' => $ticket->resolved_at ? $ticket->resolved_at->toISOString() : null,
                            'created_at' => $ticket->created_at ? $ticket->created_at->toISOString() : null,
                            'updated_at' => $ticket->updated_at ? $ticket->updated_at->toISOString() : null,
                        ];
                    } catch (\Exception $e) {
                        // Log the error but still return the ticket with basic info
                        return [
                            'id' => $ticket->id,
                            'ticket_number' => $ticket->ticket_number ?? null,
                            'issue_type' => $ticket->issue_type ?? null,
                            'subject' => $ticket->subject ?? 'Error loading ticket',
                            'description' => null,
                            'screenshot_url' => null,
                            'status' => $ticket->status ?? null,
                            'resolved_at' => null,
                            'created_at' => $ticket->created_at ? $ticket->created_at->toISOString() : null,
                            'updated_at' => $ticket->updated_at ? $ticket->updated_at->toISOString() : null,
                        ];
                    }
                });

            return response()->json([
                'success' => true,
                'tickets' => $tickets,
            ]);
        } catch (\Exception $e) {
            // Log the error

            return response()->json([
                'success' => false,
                'error' => 'Failed to load tickets',
                'message' => 'An error occurred while loading your tickets. Please try again later.'
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'issue_type' => ['required', 'in:bug,feature,question,other'],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'screenshot' => ['nullable', 'image', 'max:5120'],
            'browser_info' => ['required'],
            'page_url' => ['required', 'url'],
        ]);

        $licenseKey = config('app.license_key');
        abort_unless($licenseKey, 500, 'License key not configured.');
        abort_unless($this->subscriptionAllowed($licenseKey), 403, 'Subscription inactive.');

        $supportUrl = rtrim((string) config('app.support_api_url'), '/');
        abort_unless($supportUrl, 500, 'Support API URL not configured.');

        $user = $request->user();
        $ticketNumber = $this->generateTicketNumber();
        $screenshotPath = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store('support-tickets', 'public')
            : null;
        $browserInfo = $data['browser_info'] ?? null;
        $pageUrl = $data['page_url'] ?? null;
        $ticket = SupportTicket::create([
            'user_id' => $user?->id,
            'ticket_number' => $ticketNumber,
            'issue_type' => $data['issue_type'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'screenshot_path' => $screenshotPath,
            'browser_info' => is_string($browserInfo)
                ? (json_decode($browserInfo, true) ?: $browserInfo)
                : $browserInfo,
            'page_url' => $pageUrl,
            'status' => 'pending',
        ]);

        $payload = [
            'license_key' => $licenseKey,
            'project_key' => parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.name'),
            'project_name' => config('app.name'),
            'submitted_by_name' => $user?->name,
            'submitted_by_email' => $user?->email,
            'submitted_by_id' => $user?->id,
            'issue_type' => $data['issue_type'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'browser_info' => is_string($browserInfo) ? $browserInfo : json_encode($browserInfo),
            'page_url' => $pageUrl,
        ];

        $http = Http::timeout(20)->withoutVerifying()->withToken($licenseKey)->acceptJson();
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $http = $http->attach('screenshot', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
        }

        $response = $http->post($supportUrl . '/api/external/support-tickets', $payload);
        $responseData = $response->json();
        $ticket->update([
            'ticket_number' => data_get($responseData, 'ticket_number')
                ?? data_get($responseData, 'data.ticket_number')
                ?? $ticketNumber,
            'external_response' => is_array($responseData) ? $responseData : ['body' => $response->body()],
        ]);

        return response()->json($response->json() ?: ['message' => $response->body()], $response->status());
    }

    public function screenshot(Request $request, SupportTicket $supportTicket)
    {
        abort_unless($supportTicket->user_id === $request->user()->id, 404);

        if ($supportTicket->screenshot_path && Storage::disk('public')->exists($supportTicket->screenshot_path)) {
            return Storage::disk('public')->response($supportTicket->screenshot_path);
        }

        $licenseKey = config('app.license_key');
        $supportUrl = rtrim((string) config('app.support_api_url'), '/');
        abort_unless($licenseKey && $supportUrl && $supportTicket->ticket_number, 404);

        $response = Http::timeout(12)
            ->withoutVerifying()
            ->withToken($licenseKey)
            ->get($supportUrl . '/api/external/support-tickets/' . urlencode($supportTicket->ticket_number) . '/screenshot', [
                'license_key' => $licenseKey,
            ]);

        abort_if($response->failed(), 404);

        return response($response->body(), 200)
            ->header('Content-Type', $response->header('Content-Type', 'image/jpeg'));
    }

    private function subscriptionAllowed(string $licenseKey): bool
    {
        $apiUrl = rtrim((string) config('app.subscription_api_url'), '/');
        if (!$apiUrl) return false;

        $response = Http::timeout(10)->withoutVerifying()->post($apiUrl . '/api/subs-check', [
            'license_key' => $licenseKey,
        ]);

        if ($response->failed()) return false;

        return !in_array($response->json('status'), ['expired', 'error', 'inactive'], true);
    }

    private function generateTicketNumber(): string
    {
        return 'SUP-' . now()->format('Ymd-His') . '-' . Str::upper(Str::random(6));
    }

    private function syncPendingTicketsFromSupport(int $userId): void
    {
        $licenseKey = config('app.license_key');
        $supportUrl = rtrim((string) config('app.support_api_url'), '/');
        if (!$licenseKey || !$supportUrl) return;

        SupportTicket::query()
            ->where('user_id', $userId)
            ->whereNotNull('ticket_number')
            ->latest()
            ->take(20)
            ->get()
            ->each(function (SupportTicket $ticket) use ($licenseKey, $supportUrl) {
                $response = Http::timeout(8)
                    ->withoutVerifying()
                    ->withToken($licenseKey)
                    ->acceptJson()
                    ->get($supportUrl . '/api/external/support-tickets/' . urlencode($ticket->ticket_number), [
                        'license_key' => $licenseKey,
                    ]);

                if ($response->failed()) return;

                $status = $this->normalizeSupportStatus($response->json('status'));
                $ticket->external_response = $response->json();

                if (!$status || $status === $ticket->status) {
                    $ticket->save();
                    return;
                }

                $ticket->status = $status;
                $ticket->resolved_at = $response->json('resolved_at') ?: ($status === 'resolved' ? now() : $ticket->resolved_at);
                $ticket->save();

                if ($status === 'resolved') {
                    $ticket->user?->notify(new SupportTicketResolvedNotification($ticket));
                }
            });
    }

    private function normalizeSupportStatus(?string $status): ?string
    {
        return match (strtolower((string) $status)) {
            'closed', 'resolved' => 'resolved',
            'open', 'pending' => 'pending',
            default => $status,
        };
    }

    private function ticketHasScreenshot(SupportTicket $ticket): bool
    {
        return (bool) $ticket->screenshot_path || (bool) data_get($ticket->external_response, 'has_screenshot');
    }
}

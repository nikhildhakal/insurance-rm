<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Notifications\SupportTicketResolvedNotification;
use Illuminate\Http\Request;

class SupportTicketWebhookController extends Controller
{
    public function resolve(Request $request, string $ticketNumber)
    {
        $token = config('app.support_webhook_token');
        abort_unless($token, 500, 'Support webhook token not configured.');
        abort_unless(hash_equals($token, (string) $request->header('X-Support-Webhook-Token')), 403);

        $ticket = SupportTicket::query()
            ->where('ticket_number', $ticketNumber)
            ->firstOrFail();

        $wasResolved = $ticket->status === 'resolved';
        $ticket->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_message' => $request->input('message', $ticket->resolved_message),
            'external_response' => array_filter([
                'resolved_by' => $request->input('resolved_by'),
                'source' => 'support-webhook',
            ]),
        ]);

        if (!$wasResolved) {
            $ticket->user?->notify(new SupportTicketResolvedNotification($ticket));
        }

        return response()->json([
            'resolved' => true,
            'notified' => !$wasResolved,
            'ticket_number' => $ticket->ticket_number,
            'status' => $ticket->status,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json($this->payload($user));
    }

    private function payload($user): array
    {
        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()
                ->latest()
                ->take(20)
                ->get()
                ->map(fn ($n) => [
                    'id' => $n->id,
                    'type' => $n->type,
                    'data' => $n->data,
                    'read_at' => $n->read_at,
                    'created_at' => $n->created_at,
                ]),
        ])->getData(true);
    }

    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return response()->json(['message' => 'Notification marked as read']);
    }

    public function markReportViewed(Request $request, int $claimId)
    {
        $request->user()->unreadNotifications()
            ->where('data->claim_id', $claimId)
            ->get()
            ->filter(fn ($notification) => in_array($notification->data['type'] ?? null, ['report_submitted', 'report_forwarded'], true))
            ->each->markAsRead();

        return response()->json(['message' => 'Report notification marked as viewed']);
    }
}

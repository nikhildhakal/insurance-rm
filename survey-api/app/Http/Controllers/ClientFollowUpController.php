<?php

namespace App\Http\Controllers;

use App\Mail\FollowUpMail;
use App\Models\ClientFollowUp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ClientFollowUpController extends Controller
{
    public function index()
    {
        return ClientFollowUp::latest()->get();
    }

    public function show(ClientFollowUp $clientFollowUp)
    {
        return $clientFollowUp;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'duration' => 'required|integer|min:1',
        ]);

        return ClientFollowUp::create($validated);
    }

    public function update(Request $request, ClientFollowUp $clientFollowUp)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'duration' => 'required|integer|min:1',
        ]);

        $clientFollowUp->update($validated);

        return $clientFollowUp;
    }

    public function destroy(ClientFollowUp $clientFollowUp)
    {
        $clientFollowUp->delete();

        return response()->json([
            'message' => 'Deleted successfully'
        ]);
    }

    public function sendEmail(ClientFollowUp $clientFollowUp)
    {
        $surveyorEmail = 'sumanshrestha3141@gmail.com'; // demo hardcode
        $clientEmail   = 'sumanxrst7@gmail.com';         // demo hardcode

        Mail::to($clientEmail)->send(
            new FollowUpMail($clientFollowUp->title, $clientFollowUp->message, $surveyorEmail)
        );

        return response()->json(['message' => 'Email sent']);
    }
}

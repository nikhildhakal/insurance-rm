<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Mail\DeputationCreatedMail;
use Illuminate\Support\Facades\Log;

class DeputationEmailService
{
    public function sendDeputationCreatedEmail(Client $client, Claim $claim, User $surveyor)
    {
        try {
            Mail::to($client->email)->queue(new DeputationCreatedMail($client, $claim, $surveyor));
        } catch (\Exception $e) {
            Log::error('Failed to send deputation email: ' . $e->getMessage());
        }
    }
}

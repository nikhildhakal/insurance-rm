<?php

namespace App\Jobs;

use App\Models\Claim;
use App\Models\Client;
use App\Models\User;
use App\Notifications\SurveyorAssignedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class SendSurveyorAssignedNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public Claim $claim,
        public User $surveyor,
    ) {}

    public function handle(): void
    {
        // Notification::send($this->surveyor, new SurveyorAssignedNotification( //commented to send notification to surveyor
        Notification::sendNow($this->surveyor, new SurveyorAssignedNotification(
            $this->client,
            $this->claim,
            $this->surveyor,
        ));
    }
}

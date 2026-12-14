<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\Claim;
use App\Models\User;
use App\Notifications\RegistrationCreatedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendRegistrationNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public Claim  $claim,
        public User   $admin
    ) {}

    public function handle(): void
    {
        $this->admin->notify(new RegistrationCreatedNotification($this->client, $this->claim));
    }
}
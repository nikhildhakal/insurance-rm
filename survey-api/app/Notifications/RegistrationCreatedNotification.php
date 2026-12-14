<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Client $client,
        public Claim  $claim
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

  public function toMail(object $notifiable): MailMessage
{
    return (new MailMessage)
        ->subject('New Claim Registration — ' . $this->claim->claim_no)
        ->greeting('Hello ' . $notifiable->name . ',')
        ->line('A new claim has been registered in the system.')
        ->line('**Client:** ' . $this->client->c_name)
        ->line('**Claim No:** ' . $this->claim->claim_no)
        ->line('**Insurer:** ' . $this->claim->insurer)
        ->line('**Estimated Loss:** ' . number_format($this->claim->estimated_loss, 2))
        ->line('**Registered At:** ' . $this->claim->created_at->format('d M Y, h:i A'))
        ->action('View Claim', url('/claims'))   // ← consistent with toArray
        ->line('Please assign a surveyor at your earliest convenience.');
}
 public function toArray(object $notifiable): array
{
    return [
        'type'           => 'new_registration',
        'claim_id'       => $this->claim->id,
        'claim_no'       => $this->claim->claim_no,
        'client_name'    => $this->client->c_name,
        'insurer'        => $this->claim->insurer,
        'estimated_loss' => $this->claim->estimated_loss,
        'title'          => 'New Claim Registration',
        'message'        => 'Claim ' . $this->claim->claim_no . ' registered for ' . $this->client->c_name,
        'url'            => url('/claims'),   // ← absolute URL, not relative
    ];
}
}
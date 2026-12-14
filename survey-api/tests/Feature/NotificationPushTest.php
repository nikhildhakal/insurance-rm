<?php

namespace Tests\Feature;

use App\Events\NotificationStored;
use App\Jobs\HeartbeatJob;
use App\Notifications\PolicyExpiryNotification;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Support\PolicyRollupSchema;
use Tests\TestCase;

class NotificationPushTest extends TestCase
{
    use PolicyRollupSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootRollupDatabase();
    }

    public function test_every_database_notification_is_announced_to_its_user_only(): void
    {
        $user = $this->makeUser(7, 1);
        Event::fake([NotificationStored::class]);

        $user->notify(new PolicyExpiryNotification(1, 'Title', 'Message'));

        Event::assertDispatched(NotificationStored::class, function (NotificationStored $event) {
            return $event instanceof ShouldDispatchAfterCommit
                && $event->broadcastOn()->name === 'private-App.Models.User.7'
                && $event->broadcastWith() === [];
        });
    }

    public function test_other_channels_are_not_announced(): void
    {
        $user = $this->makeUser(7, 1);
        Event::fake([NotificationStored::class]);

        event(new NotificationSent($user, new PolicyExpiryNotification(1, 'Title', 'Message'), 'mail'));

        Event::assertNotDispatched(NotificationStored::class);
    }

    public function test_users_may_only_listen_to_their_own_channel(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'key',
            'broadcasting.connections.reverb.secret' => 'secret',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);
        require base_path('routes/channels.php');
        $user = $this->makeUser(7, 1);
        $listen = fn (int $id) => $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '1.1', 'channel_name' => "private-App.Models.User.$id",
        ]);

        $listen(7)->assertUnauthorized();
        $this->actingAs($user, 'sanctum');
        $listen(7)->assertOk()->assertJsonStructure(['auth']);
        $listen(8)->assertForbidden();
    }

    public function test_heartbeat_pings_only_when_configured_and_the_socket_server_answers(): void
    {
        Http::fake();
        config(['services.heartbeat.url' => null, 'broadcasting.default' => 'log']);
        (new HeartbeatJob())->handle();
        Http::assertNothingSent();

        config(['services.heartbeat.url' => 'https://monitor.test/ping']);
        (new HeartbeatJob())->handle();
        Http::assertSentCount(1);

        // Nothing listens on port 1, so the monitor must not hear from us.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1,
        ]);
        (new HeartbeatJob())->handle();
        Http::assertSentCount(1);
    }
}

<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/**
 * Pings an external monitor. A ping only arrives when the scheduler queued this job, Redis
 * held it, a worker ran it and the socket server answered, so silence means one is down.
 */
class HeartbeatJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    // A stopped worker must not leave the lock held for ever.
    public int $uniqueFor = 600;

    public function handle(): void
    {
        $url = config('services.heartbeat.url');
        if (!$url) {
            return;
        }

        if (config('broadcasting.default') === 'reverb') {
            $options = config('broadcasting.connections.reverb.options');
            $socket = @fsockopen($options['host'], (int) $options['port'], $code, $error, 3);
            if (!$socket) {
                report(new \RuntimeException("Reverb is unreachable: $error"));

                return;
            }
            fclose($socket);
        }

        Http::timeout(10)->get($url)->throw();
    }
}

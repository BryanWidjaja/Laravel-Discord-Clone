<?php

namespace App\Services;

use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Log;

class RealtimeBroadcaster
{
    public function send(object $event): void
    {
        try {
            broadcast($event);
        } catch (BroadcastException $exception) {
            Log::warning('Real-time broadcast failed; the change was saved but not pushed live.', [
                'event' => $event::class,
                'error' => $exception->getMessage()
            ]);
        }
    }
}

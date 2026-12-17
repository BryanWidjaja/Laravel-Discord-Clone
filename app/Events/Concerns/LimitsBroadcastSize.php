<?php

namespace App\Events\Concerns;

trait LimitsBroadcastSize
{
    private const MAX_MESSAGE_BYTES = 9000;

    private function withinBroadcastLimit(array $message): array
    {
        if (strlen(json_encode($message)) <= self::MAX_MESSAGE_BYTES) {
            return $message;
        }

        return [...$message, 'content' => '', 'is_partial' => true];
    }
}

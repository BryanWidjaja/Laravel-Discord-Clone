<?php

namespace App\Enums;

enum PresenceStatus: string
{
    case Online = 'online';
    case Away = 'away';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Away => 'Away',
            self::Offline => 'Offline'
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Offline;
    }
}

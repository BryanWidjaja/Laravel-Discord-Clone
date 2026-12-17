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
            self::Online => __('workspace.presence.online'),
            self::Away => __('workspace.presence.away'),
            self::Offline => __('workspace.presence.offline')
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Offline;
    }
}

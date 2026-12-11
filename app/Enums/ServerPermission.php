<?php

namespace App\Enums;

enum ServerPermission: int
{
    case Administrator = 1 << 0;
    case ManageServer = 1 << 1;
    case ManageRoles = 1 << 2;
    case ManageChannels = 1 << 3;
    case KickMembers = 1 << 4;
    case ManageMessages = 1 << 5;
    case PinMessages = 1 << 6;
    case MentionEveryone = 1 << 7;
    case CreateInvite = 1 << 8;

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::ManageServer => 'Manage Server',
            self::ManageRoles => 'Manage Roles',
            self::ManageChannels => 'Manage Channels',
            self::KickMembers => 'Kick Members',
            self::ManageMessages => 'Manage Messages',
            self::PinMessages => 'Pin Messages',
            self::MentionEveryone => 'Mention Everyone',
            self::CreateInvite => 'Create Invite'
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Administrator => 'Grants every permission.',
            self::ManageServer => 'Edit the server profile.',
            self::ManageRoles => 'Create, edit and assign roles below their own.',
            self::ManageChannels => 'Create, rename and delete channels.',
            self::KickMembers => 'Remove members ranked below them.',
            self::ManageMessages => 'Delete messages sent by others.',
            self::PinMessages => 'Pin and unpin channel messages.',
            self::MentionEveryone => 'Notify with @everyone, @here and any role.',
            self::CreateInvite => 'Create invite links.'
        };
    }

    public function isGrantedBy(int $bits): bool
    {
        return ($bits & ($this->value | self::Administrator->value)) !== 0;
    }
}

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
            self::Administrator => __('servers.permissions.administrator.label'),
            self::ManageServer => __('servers.permissions.manage_server.label'),
            self::ManageRoles => __('servers.permissions.manage_roles.label'),
            self::ManageChannels => __('servers.permissions.manage_channels.label'),
            self::KickMembers => __('servers.permissions.kick_members.label'),
            self::ManageMessages => __('servers.permissions.manage_messages.label'),
            self::PinMessages => __('servers.permissions.pin_messages.label'),
            self::MentionEveryone => __('servers.permissions.mention_everyone.label'),
            self::CreateInvite => __('servers.permissions.create_invite.label')
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Administrator => __('servers.permissions.administrator.description'),
            self::ManageServer => __('servers.permissions.manage_server.description'),
            self::ManageRoles => __('servers.permissions.manage_roles.description'),
            self::ManageChannels => __('servers.permissions.manage_channels.description'),
            self::KickMembers => __('servers.permissions.kick_members.description'),
            self::ManageMessages => __('servers.permissions.manage_messages.description'),
            self::PinMessages => __('servers.permissions.pin_messages.description'),
            self::MentionEveryone => __('servers.permissions.mention_everyone.description'),
            self::CreateInvite => __('servers.permissions.create_invite.description')
        };
    }

    public function isGrantedBy(int $bits): bool
    {
        return ($bits & ($this->value | self::Administrator->value)) !== 0;
    }
}

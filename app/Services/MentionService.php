<?php

namespace App\Services;

use App\Enums\ServerPermission;
use App\Models\Message;
use App\Models\Server;
use App\Models\ServerMember;
use App\Models\ServerRole;
use App\Models\User;

class MentionService
{
    private const EVERYONE_TAG = 'everyone';
    private const HERE_TAG = 'here';

    public function resolveUserIds(Message $message): array
    {
        $taggedIds = $this->resolveTaggedUserIds($message);
        $repliedToId = $message->replyTo?->user_id;

        if ($repliedToId === null || (int) $repliedToId === (int) $message->user_id) {
            return $taggedIds;
        }

        return array_values(array_unique([...$taggedIds, (int) $repliedToId]));
    }

    private function resolveTaggedUserIds(Message $message): array
    {
        if (! str_contains((string) $message->content, '@')) {
            return [];
        }

        if ($message->channel_id === null) {
            return $this->resolveRoomUserIds($message);
        }

        return $this->resolveChannelUserIds($message);
    }

    private function resolveChannelUserIds(Message $message): array
    {
        $content = $message->content;
        $server = $message->channel->server;
        $sender = $message->user;
        $canMentionEveryone = $sender !== null
            && $server->hasPermission($sender, ServerPermission::MentionEveryone);
        $isEveryonePinged = $canMentionEveryone && $this->isTagged($content, self::EVERYONE_TAG);
        $isHerePinged = $canMentionEveryone && $this->isTagged($content, self::HERE_TAG);
        $pingedRoleIds = $this->pingedRoleIds($server, $content, $canMentionEveryone);
        $members = ServerMember::query()
            ->with(['user:id,username,presence_status,last_active_at', 'roles'])
            ->where('server_id', $server->id)
            ->get();

        $userIds = [];

        foreach ($members as $member) {
            if ($member->user === null) {
                continue;
            }

            $hasPingedRole = $member->roles->contains(
                fn (ServerRole $role) => in_array($role->id, $pingedRoleIds, true)
            );
            $isPinged = $isEveryonePinged
                || $hasPingedRole
                || $this->isPingedDirectly($member->user, $content, $isHerePinged);

            if ($isPinged) {
                $userIds[] = (int) $member->user_id;
            }
        }

        return $userIds;
    }

    private function pingedRoleIds(Server $server, string $content, bool $canMentionEveryone): array
    {
        $pingedRoles = $server->roles()->get()->filter(
            fn (ServerRole $role) => ($canMentionEveryone || $role->is_mentionable)
                && $this->isTagged($content, $role->name)
        );

        return $pingedRoles->modelKeys();
    }

    private function resolveRoomUserIds(Message $message): array
    {
        $content = $message->content;
        $isEveryonePinged = $this->isTagged($content, self::EVERYONE_TAG);
        $isHerePinged = $this->isTagged($content, self::HERE_TAG);
        $participants = $message->chatRoom->participants()
            ->get(['users.id', 'users.username', 'users.presence_status', 'users.last_active_at']);

        $userIds = [];

        foreach ($participants as $participant) {
            $isPinged = $isEveryonePinged
                || $this->isPingedDirectly($participant, $content, $isHerePinged);

            if ($isPinged) {
                $userIds[] = (int) $participant->id;
            }
        }

        return $userIds;
    }

    private function isPingedDirectly(User $user, string $content, bool $isHerePinged): bool
    {
        $isHere = $isHerePinged && $user->presence_status->isActive();

        return $isHere || $this->isTagged($content, $user->username);
    }

    private function isTagged(string $content, string $name): bool
    {
        $pattern = '/@' . preg_quote($name, '/') . '(?![A-Za-z0-9_\-]|\.[A-Za-z0-9_])/iu';

        return preg_match($pattern, $content) === 1;
    }
}

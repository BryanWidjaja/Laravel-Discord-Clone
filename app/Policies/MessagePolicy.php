<?php

namespace App\Policies;

use App\Enums\ServerPermission;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class MessagePolicy
{
    public function update(User $user, Message $message): bool
    {
        return $this->isAuthor($user, $message) && $this->canAccessTarget($user, $message);
    }

    public function delete(User $user, Message $message): bool
    {
        if (! $this->canAccessTarget($user, $message)) {
            return false;
        }

        return $this->isAuthor($user, $message)
            || $this->hasServerPermission($user, $message, ServerPermission::ManageMessages);
    }

    public function pin(User $user, Message $message): bool
    {
        if (! $this->canAccessTarget($user, $message)) {
            return false;
        }

        return $message->channel_id === null
            || $this->hasServerPermission($user, $message, ServerPermission::PinMessages);
    }

    private function isAuthor(User $user, Message $message): bool
    {
        return (int) $message->user_id === (int) $user->id;
    }

    private function hasServerPermission(
        User $user,
        Message $message,
        ServerPermission $permission
    ): bool {
        return $message->channel?->server?->hasPermission($user, $permission) ?? false;
    }

    private function canAccessTarget(User $user, Message $message): bool
    {
        if ($message->channel_id !== null) {
            return Gate::forUser($user)->allows('view', $message->channel);
        }

        return Gate::forUser($user)->allows('view', $message->chatRoom);
    }
}

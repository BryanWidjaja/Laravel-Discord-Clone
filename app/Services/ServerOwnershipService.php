<?php

namespace App\Services;

use App\Models\Server;
use App\Models\ServerMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServerOwnershipService
{
    public function transfer(Server $server, User $currentOwner, User $newOwner): Server
    {
        if (! $server->isOwnedBy($currentOwner)) {
            abort(403, 'Only the server owner can transfer ownership.');
        }

        if ((int) $newOwner->id === (int) $currentOwner->id) {
            throw ValidationException::withMessages([
                'user_id' => 'You already own this server.'
            ]);
        }

        $isMember = ServerMember::query()
            ->where('server_id', $server->id)
            ->where('user_id', $newOwner->id)
            ->exists();

        if (! $isMember) {
            throw ValidationException::withMessages([
                'user_id' => 'The target user must be a member of this server.'
            ]);
        }

        return DB::transaction(function () use ($server, $currentOwner, $newOwner) {
            $server->update([
                'owner_id' => $newOwner->id
            ]);
            ServerMember::query()->firstOrCreate([
                'server_id' => $server->id,
                'user_id' => $currentOwner->id
            ]);

            return $server->refresh();
        });
    }
}

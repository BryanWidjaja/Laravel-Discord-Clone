<?php

namespace App\Services;

use App\Enums\ServerCategory;
use App\Models\Channel;
use App\Models\Message;
use App\Models\Server;
use App\Models\ServerInvite;
use App\Models\ServerMember;
use App\Models\ServerRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use finfo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServerService
{
    private const CROPPED_IMAGE_MIME_TYPE = 'image/png';

    private const MAX_CROPPED_IMAGE_BYTES = 5 * 1024 * 1024;

    private const INVITE_CODE_LENGTH = 10;

    private const DEFAULT_CHANNEL_NAME = 'general';

    public function __construct(private readonly FileCleanupService $fileCleanupService)
    {
    }

    public function createServer(User $owner, array $attributes): Server
    {
        $iconPath = $this->storeBase64Image($attributes['cropped_icon'] ?? null, 'server-icons');
        $bannerPath = $this->storeBase64Image(
            $attributes['cropped_banner'] ?? null,
            'server-banners'
        );

        return DB::transaction(function () use ($owner, $attributes, $iconPath, $bannerPath) {
            $server = Server::create([
                'owner_id' => $owner->id,
                'name' => trim($attributes['name']),
                'description' => trim($attributes['description']),
                'category' => ServerCategory::from($attributes['category']),
                'icon_path' => $iconPath,
                'banner_path' => $bannerPath
            ]);

            ServerMember::create([
                'server_id' => $server->id,
                'user_id' => $owner->id
            ]);

            Channel::create([
                'server_id' => $server->id,
                'name' => self::DEFAULT_CHANNEL_NAME
            ]);

            ServerInvite::create([
                'server_id' => $server->id,
                'inviter_id' => $owner->id,
                'code' => strtoupper(Str::random(self::INVITE_CODE_LENGTH)),
                'expires_at' => null
            ]);

            return $server;
        });
    }

    public function updateServer(Server $server, array $attributes): Server
    {
        $payload = [];

        if (isset($attributes['name'])) {
            $payload['name'] = trim($attributes['name']);
        }

        if (isset($attributes['description'])) {
            $payload['description'] = trim($attributes['description']);
        }

        if (isset($attributes['category'])) {
            $payload['category'] = ServerCategory::from($attributes['category']);
        }

        $payload += $this->imagePayload($attributes, 'icon', 'server-icons');
        $payload += $this->imagePayload($attributes, 'banner', 'server-banners');

        $replacedImagePaths = $this->fileCleanupService->replacedImagePaths($server, $payload);

        if (count($payload) > 0) {
            $server->update($payload);
        }

        $this->fileCleanupService->deleteStoredImages($replacedImagePaths);

        return $server->refresh();
    }

    private function imagePayload(array $attributes, string $field, string $directory): array
    {
        $pathColumn = $field . '_path';

        if (! empty($attributes['remove_' . $field])) {
            return [$pathColumn => null];
        }

        if (empty($attributes['cropped_' . $field])) {
            return [];
        }

        $storedPath = $this->storeBase64Image($attributes['cropped_' . $field], $directory);

        if ($storedPath === null) {
            return [];
        }

        return [$pathColumn => $storedPath];
    }

    public function createChannel(Server $server, string $rawName): Channel
    {
        $normalizedName = Channel::normalizeName($rawName);

        if ($normalizedName === '') {
            throw ValidationException::withMessages([
                'name' => __('servers.messages.channel_name_alphanumeric')
            ]);
        }

        $exists = $server->channels()
            ->where('name', $normalizedName)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => __('servers.messages.channel_name_duplicate')
            ]);
        }

        return Channel::create([
            'server_id' => $server->id,
            'name' => $normalizedName
        ]);
    }

    public function renameChannel(Channel $channel, string $rawName): Channel
    {
        $normalizedName = Channel::normalizeName($rawName);

        if ($normalizedName === '') {
            throw ValidationException::withMessages([
                'name' => __('servers.messages.channel_name_alphanumeric')
            ]);
        }

        $exists = Channel::query()
            ->where('server_id', $channel->server_id)
            ->where('name', $normalizedName)
            ->where('id', '!=', $channel->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => __('servers.messages.channel_name_taken')
            ]);
        }

        $channel->update(['name' => $normalizedName]);

        return $channel->refresh();
    }

    public function createInvite(
        Server $server,
        User $inviter,
        string $expirationPreset
    ): ServerInvite {
        $expiresAt = match ($expirationPreset) {
            '30m' => CarbonImmutable::now()->addMinutes(30),
            '1h' => CarbonImmutable::now()->addHour(),
            '6h' => CarbonImmutable::now()->addHours(6),
            '12h' => CarbonImmutable::now()->addHours(12),
            '1d' => CarbonImmutable::now()->addDay(),
            '7d' => CarbonImmutable::now()->addDays(7),
            default => null
        };

        return ServerInvite::create([
            'server_id' => $server->id,
            'inviter_id' => $inviter->id,
            'code' => strtoupper(Str::random(self::INVITE_CODE_LENGTH)),
            'expires_at' => $expiresAt
        ]);
    }

    public function leaveServer(Server $server, User $user): string
    {
        $membership = ServerMember::query()
            ->where('server_id', $server->id)
            ->where('user_id', $user->id)
            ->first();

        if ($membership === null) {
            abort(403, __('servers.messages.not_a_member'));
        }

        if (! $server->isOwnedBy($user)) {
            $membership->delete();

            return 'left';
        }

        $otherMemberCount = ServerMember::query()
            ->where('server_id', $server->id)
            ->where('user_id', '!=', $user->id)
            ->count();

        if ($otherMemberCount > 0) {
            throw ValidationException::withMessages([
                'server' => __('servers.messages.transfer_before_leaving')
            ]);
        }

        $this->deleteServer($server);

        return 'deleted';
    }

    public function deleteServer(Server $server): void
    {
        $messageQuery = Message::query()->whereIn('channel_id', $server->channels()->select('id'));

        $this->fileCleanupService->deleteMessageAttachments($messageQuery);
        $this->fileCleanupService->deleteStoredImages([$server->icon_path, $server->banner_path]);
        $server->delete();
    }

    public function groupedParticipants(Server $server, Collection $memberships): array
    {
        $sections = [];

        foreach ($server->roles()->where('is_hoisted', true)->get() as $role) {
            $sections['role-' . $role->id] = ['label' => $role->name, 'entries' => []];
        }

        $sections['members'] = ['label' => __('workspace.presence.online'), 'entries' => []];
        $sections['offline'] = ['label' => __('workspace.presence.offline'), 'entries' => []];

        foreach ($memberships as $membership) {
            if ($membership->user === null) {
                continue;
            }

            $rankedRoles = $membership->roles->sortByDesc('position');
            $colorRole = $rankedRoles->first(
                fn (ServerRole $role) => $role->displayColor() !== null
            );
            $sections[$this->sectionKeyFor($membership)]['entries'][] = [
                'user' => $membership->user,
                'color' => $colorRole?->displayColor()
            ];
        }

        return array_filter($sections, fn (array $section) => $section['entries'] !== []);
    }

    private function sectionKeyFor(ServerMember $membership): string
    {
        if (! $membership->user->presence_status->isActive()) {
            return 'offline';
        }

        $rankedRoles = $membership->roles->sortByDesc('position');
        $hoistedRole = $rankedRoles->firstWhere('is_hoisted', true);

        return $hoistedRole === null ? 'members' : 'role-' . $hoistedRole->id;
    }

    public function storeBase64Image(?string $dataUrl, string $directory): ?string
    {
        if (! is_string($dataUrl) || ! str_starts_with($dataUrl, 'data:image/')) {
            return null;
        }

        $parts = explode(',', $dataUrl, 2);

        if (count($parts) !== 2) {
            return null;
        }

        $decoded = base64_decode($parts[1], true);

        if ($decoded === false || strlen($decoded) > self::MAX_CROPPED_IMAGE_BYTES) {
            return null;
        }

        $detectedMimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($decoded);

        if ($detectedMimeType !== self::CROPPED_IMAGE_MIME_TYPE) {
            return null;
        }

        $filePath = $directory . '/' . Str::uuid()->toString() . '.png';
        Storage::disk('public')->put($filePath, $decoded);

        return $filePath;
    }
}

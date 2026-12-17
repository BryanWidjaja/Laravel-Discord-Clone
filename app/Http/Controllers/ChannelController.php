<?php

namespace App\Http\Controllers;

use App\Events\ServerChanged;
use App\Models\Channel;
use App\Models\Server;
use App\Services\FileCleanupService;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChannelController extends Controller
{
    public function __construct(
        private readonly ServerService $serverService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster,
        private readonly FileCleanupService $fileCleanupService
    ) {
    }

    public function store(Request $request, Server $server): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageChannels', $server);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100']
        ]);

        $channel = $this->serverService->createChannel($server, $validated['name']);
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json([
                'channel' => [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'url' => route('servers.channels.show', [$server, $channel])
                ]
            ], 201);
        }

        return redirect()
            ->route('servers.channels.show', [$server, $channel])
            ->with('status', __('servers.messages.channel_created', ['name' => $channel->name]));
    }

    public function update(
        Request $request,
        Server $server,
        Channel $channel
    ): RedirectResponse|JsonResponse {
        Gate::authorize('manageChannels', $server);

        if ((int) $channel->server_id !== (int) $server->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100']
        ]);

        $updatedChannel = $this->serverService->renameChannel($channel, $validated['name']);
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json([
                'channel' => [
                    'id' => $updatedChannel->id,
                    'name' => $updatedChannel->name
                ]
            ]);
        }

        return back()->with(
            'status',
            __('servers.messages.channel_renamed', ['name' => $updatedChannel->name])
        );
    }

    public function destroy(
        Request $request,
        Server $server,
        Channel $channel
    ): RedirectResponse|JsonResponse {
        Gate::authorize('manageChannels', $server);

        if ((int) $channel->server_id !== (int) $server->id) {
            abort(404);
        }

        if ($server->channels()->count() <= 1) {
            return back()->withErrors([
                'channel' => __('servers.messages.channel_minimum_one')
            ]);
        }

        $this->fileCleanupService->deleteMessageAttachments($channel->messages()->getQuery());
        $channel->delete();
        $this->realtimeBroadcaster->send(new ServerChanged($server->id));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('servers.messages.channel_deleted')
            ]);
        }

        return redirect()
            ->route('servers.show', $server)
            ->with('status', __('servers.messages.channel_deleted'));
    }
}

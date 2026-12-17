<?php

namespace App\Http\Controllers;

use App\Events\ServerChanged;
use App\Models\Server;
use App\Models\ServerInvite;
use App\Models\ServerMember;
use App\Services\RealtimeBroadcaster;
use App\Services\ServerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServerInviteController extends Controller
{
    public function __construct(
        private readonly ServerService $serverService,
        private readonly RealtimeBroadcaster $realtimeBroadcaster
    ) {
    }

    public function store(Request $request, Server $server): JsonResponse|RedirectResponse
    {
        Gate::authorize('createInvite', $server);

        $validated = $request->validate([
            'expiration' => [
                'nullable',
                'string',
                Rule::in(['never', '30m', '1h', '6h', '12h', '1d', '7d'])
            ]
        ]);

        $preset = $validated['expiration'] ?? 'never';
        $invite = $this->serverService->createInvite($server, $request->user(), $preset);

        if ($request->expectsJson()) {
            return response()->json([
                'code' => $invite->code,
                'url' => route('invites.show', $invite->code),
                'expires_at' => $invite->expires_at?->toIso8601String()
            ], 201);
        }

        return back()->with(
            'status',
            __('servers.messages.invite_generated', ['code' => $invite->code])
        );
    }

    public function show(Request $request, string $code): View
    {
        $invite = ServerInvite::query()
            ->with(['server' => function ($query) {
                $query->withCount('members');
            }])
            ->where('code', strtoupper(trim($code)))
            ->first();

        $alreadyMember = false;

        if ($invite !== null && $request->user() !== null) {
            $alreadyMember = ServerMember::query()
                ->where('server_id', $invite->server_id)
                ->where('user_id', $request->user()->id)
                ->exists();
        }

        return view('servers.invite', [
            'invite' => $invite,
            'alreadyMember' => $alreadyMember
        ]);
    }

    public function accept(Request $request, string $code): RedirectResponse
    {
        $invite = ServerInvite::query()
            ->with('server')
            ->where('code', strtoupper(trim($code)))
            ->first();

        if ($invite === null || $invite->isExpired()) {
            return redirect()
                ->route('home')
                ->withErrors(['invite' => __('servers.messages.invite_invalid')]);
        }

        $membership = ServerMember::query()->firstOrCreate([
            'server_id' => $invite->server_id,
            'user_id' => $request->user()->id
        ]);

        if ($membership->wasRecentlyCreated) {
            $this->realtimeBroadcaster->send(new ServerChanged($invite->server_id));
        }

        return redirect()
            ->route('servers.show', $invite->server)
            ->with('status', __('servers.messages.joined_server', [
                'name' => $invite->server->name,
            ]));
    }
}

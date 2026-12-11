<?php

namespace App\Http\Controllers;

use App\Services\FriendService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly FriendService $friendService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $servers = $user->servers()->orderBy('server_members.id')->get();
        $chatRooms = $user->chatRooms()
            ->with('participants')
            ->orderByDesc('chat_rooms.updated_at')
            ->get();

        $friends = $this->friendService->categorizedFor($user);
        $acceptedFriends = $friends['all']->pluck('user');

        return view('home.index', [
            'servers' => $servers,
            'chatRooms' => $chatRooms,
            'friends' => $friends,
            'acceptedFriends' => $acceptedFriends,
            'activeRoom' => null
        ]);
    }
}

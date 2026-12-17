<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\ChatRoomController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\ServerInviteController;
use App\Http\Controllers\ServerMemberController;
use App\Http\Controllers\ServerRoleController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UserSettingsController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return redirect()->route('login');
})->name('root');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])
        ->middleware('throttle:login')
        ->name('login.submit');

    Route::get('/register', [RegisterController::class, 'showStepOne'])->name('register');
    Route::post('/register/step-1', [RegisterController::class, 'storeStepOne'])
        ->name('register.step1.store');
    Route::get('/register/step-2', [RegisterController::class, 'showStepTwo'])
        ->name('register.step2');
    Route::post('/register/step-2', [RegisterController::class, 'storeStepTwo'])
        ->name('register.step2.store');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])
        ->name('password.request');
    Route::post('/forgot-password/email', [ForgotPasswordController::class, 'verifyEmail'])
        ->middleware('throttle:recovery')
        ->name('password.email');
    Route::post('/forgot-password/security', [ForgotPasswordController::class, 'verifySecurity'])
        ->middleware('throttle:recovery')
        ->name('password.security');
    Route::post('/forgot-password/reset', [ForgotPasswordController::class, 'resetPassword'])
        ->middleware('throttle:recovery')
        ->name('password.reset');
    Route::post('/forgot-password/restart', [ForgotPasswordController::class, 'restart'])
        ->name('password.restart');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/presence', [PresenceController::class, 'update'])->name('presence.update');
    Route::get('/users/{user}/profile', [UserProfileController::class, 'show'])
        ->name('users.profile');

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/friends/list', [FriendController::class, 'index'])->name('friends.index');
    Route::post('/friends/requests', [FriendController::class, 'store'])->name('friends.store');
    Route::post('/friends/requests/{friendship}/accept', [FriendController::class, 'accept'])
        ->name('friends.accept');
    Route::delete('/friends/requests/{friendship}', [FriendController::class, 'destroy'])
        ->name('friends.destroy');

    Route::post('/chat-rooms', [ChatRoomController::class, 'store'])->name('chat-rooms.store');
    Route::get('/chat-rooms/{chatRoom}', [ChatRoomController::class, 'show'])
        ->name('chat-rooms.show');
    Route::patch('/chat-rooms/{chatRoom}', [ChatRoomController::class, 'update'])
        ->name('chat-rooms.update');
    Route::post('/chat-rooms/{chatRoom}/leave', [ChatRoomController::class, 'leave'])
        ->name('chat-rooms.leave');
    Route::get('/chat-rooms/{chatRoom}/messages', [MessageController::class, 'indexChatRoom'])
        ->name('chat-rooms.messages.index');
    Route::get('/chat-rooms/{chatRoom}/pins', [MessageController::class, 'pinnedChatRoom'])
        ->name('chat-rooms.pins.index');
    Route::post('/chat-rooms/{chatRoom}/read', [MessageController::class, 'markChatRoomRead'])
        ->name('chat-rooms.read');
    Route::post('/chat-rooms/{chatRoom}/messages', [MessageController::class, 'storeChatRoom'])
        ->middleware('throttle:chat-message')
        ->name('chat-rooms.messages.store');

    Route::get('/channels/{channel}/messages', [MessageController::class, 'indexChannel'])
        ->name('channels.messages.index');
    Route::get('/channels/{channel}/pins', [MessageController::class, 'pinnedChannel'])
        ->name('channels.pins.index');
    Route::post('/channels/{channel}/read', [MessageController::class, 'markChannelRead'])
        ->name('channels.read');
    Route::post('/channels/{channel}/messages', [MessageController::class, 'storeChannel'])
        ->middleware('throttle:chat-message')
        ->name('channels.messages.store');
    Route::patch('/messages/{message}', [MessageController::class, 'update'])
        ->name('messages.update');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])
        ->name('messages.destroy');
    Route::post('/messages/{message}/reactions', [ReactionController::class, 'toggle'])
        ->name('messages.reactions.toggle');
    Route::post('/messages/{message}/pin', [MessageController::class, 'togglePin'])
        ->name('messages.pin.toggle');

    Route::post('/servers', [ServerController::class, 'store'])->name('servers.store');
    Route::get('/servers/{server}', [ServerController::class, 'show'])->name('servers.show');
    Route::get('/servers/{server}/channels/{channel}', [ServerController::class, 'showChannel'])
        ->name('servers.channels.show');
    Route::patch('/servers/{server}', [ServerController::class, 'update'])->name('servers.update');
    Route::delete('/servers/{server}', [ServerController::class, 'destroy'])
        ->name('servers.destroy');
    Route::post('/servers/{server}/leave', [ServerController::class, 'leave'])
        ->name('servers.leave');
    Route::get('/servers/{server}/search', [ServerController::class, 'search'])
        ->name('servers.search');

    Route::post('/servers/{server}/channels', [ChannelController::class, 'store'])
        ->name('servers.channels.store');
    Route::patch('/servers/{server}/channels/{channel}', [ChannelController::class, 'update'])
        ->name('servers.channels.update');
    Route::delete('/servers/{server}/channels/{channel}', [ChannelController::class, 'destroy'])
        ->name('servers.channels.destroy');

    Route::post('/servers/{server}/invites', [ServerInviteController::class, 'store'])
        ->name('servers.invites.store');
    Route::get('/invite/{code}', [ServerInviteController::class, 'show'])->name('invites.show');
    Route::post('/invite/{code}/accept', [ServerInviteController::class, 'accept'])
        ->name('invites.accept');

    Route::get('/servers/{server}/members', [ServerMemberController::class, 'index'])
        ->name('servers.members.index');
    Route::put(
        '/servers/{server}/members/{member}/roles',
        [ServerMemberController::class, 'updateRoles']
    )->name('servers.members.roles');
    Route::post('/servers/{server}/roles', [ServerRoleController::class, 'store'])
        ->name('servers.roles.store');
    Route::patch('/servers/{server}/roles/{role}', [ServerRoleController::class, 'update'])
        ->name('servers.roles.update');
    Route::delete('/servers/{server}/roles/{role}', [ServerRoleController::class, 'destroy'])
        ->name('servers.roles.destroy');
    Route::post('/servers/{server}/roles/{role}/move', [ServerRoleController::class, 'move'])
        ->name('servers.roles.move');
    Route::delete('/servers/{server}/members/{member}', [ServerMemberController::class, 'destroy'])
        ->name('servers.members.destroy');
    Route::post(
        '/servers/{server}/transfer-ownership',
        [ServerMemberController::class, 'transferOwnership']
    )
        ->name('servers.transfer-ownership');

    Route::get('/settings', [UserSettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/language', [UserSettingsController::class, 'language'])
        ->name('settings.language');
    Route::patch('/settings/profile', [UserSettingsController::class, 'updateProfile'])
        ->name('settings.profile.update');
    Route::post(
        '/settings/password/verify-security',
        [UserSettingsController::class, 'verifySecurity']
    )
        ->middleware('throttle:recovery')
        ->name('settings.password.verify');
    Route::patch('/settings/password', [UserSettingsController::class, 'updatePassword'])
        ->name('settings.password.update');
    Route::delete('/settings/account', [UserSettingsController::class, 'destroyAccount'])
        ->name('settings.account.destroy');
});

<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PresenceStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string']
        ]);

        $user = User::query()
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        $hasPassword = $user !== null && is_string($user->password);
        $isPasswordCorrect = $hasPassword && Hash::check($validated['password'], $user->password);

        if (! $isPasswordCorrect) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email address or password.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $user->update([
            'presence_status' => PresenceStatus::Online,
            'last_active_at' => now()
        ]);

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $user->update([
                'presence_status' => PresenceStatus::Offline,
                'last_active_at' => now()
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

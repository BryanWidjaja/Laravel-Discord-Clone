<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PresenceStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DiscriminatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly DiscriminatorService $discriminatorService)
    {
    }

    public function redirect(): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()
                ->route('login')
                ->with(
                    'oauth_notice',
                    'Google Sign-In is not set up. Please sign in with your email and password.'
                );
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()
                ->route('login')
                ->with(
                    'oauth_notice',
                    'Google Sign-In is not set up. Please sign in with your email and password.'
                );
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Unable to complete Google Sign-In. Please try again.']);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Google did not provide a valid email address.']);
        }

        $user = User::query()
            ->where('google_id', (string) $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user !== null) {
            if ($user->google_id === null) {
                $user->google_id = (string) $googleUser->getId();
            }

            $user->presence_status = PresenceStatus::Online;
            $user->last_active_at = now();
            $user->save();
        } else {
            $baseName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $googleUser->getNickname());

            if (! is_string($baseName) || strlen($baseName) < 3) {
                $emailPrefix = explode('@', $email)[0];
                $baseName = preg_replace('/[^A-Za-z0-9_]/', '', $emailPrefix);
            }

            if (! is_string($baseName) || strlen($baseName) < 3) {
                $baseName = 'user' . random_int(100, 999);
            }

            $username = substr($baseName, 0, 24);
            $discriminator = $this->discriminatorService->generateUniqueFor($username);
            $displayName = $googleUser->getName();

            if (! is_string($displayName) || trim($displayName) === '') {
                $displayName = $username;
            }

            $user = User::create([
                'username' => $username,
                'discriminator' => $discriminator,
                'display_name' => $displayName,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'google_id' => (string) $googleUser->getId(),
                'avatar_path' => $googleUser->getAvatar(),
                'presence_status' => PresenceStatus::Online,
                'last_active_at' => now()
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function isConfigured(): bool
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        $hasClientId = is_string($clientId) && trim($clientId) !== '';
        $hasClientSecret = is_string($clientSecret) && trim($clientSecret) !== '';

        return $hasClientId && $hasClientSecret;
    }
}

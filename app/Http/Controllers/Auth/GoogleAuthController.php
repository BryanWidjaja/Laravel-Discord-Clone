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
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    private const MIN_USERNAME_LENGTH = 3;

    private const MAX_USERNAME_LENGTH = 24;

    private const RANDOM_PASSWORD_LENGTH = 32;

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
                    __('auth.google.not_configured')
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
                    __('auth.google.not_configured')
                );
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('login')
                ->withErrors(['email' => __('auth.google.failed')]);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => __('auth.google.missing_email')]);
        }

        $user = User::query()
            ->where('google_id', (string) $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user !== null) {
            $this->markGoogleUserActive($user, (string) $googleUser->getId());
        } else {
            $user = $this->createGoogleUser($googleUser, $email);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function markGoogleUserActive(User $user, string $googleId): void
    {
        if ($user->google_id === null) {
            $user->google_id = $googleId;
        }

        $user->presence_status = PresenceStatus::Online;
        $user->last_active_at = now();
        $user->save();
    }

    private function createGoogleUser(SocialiteUser $googleUser, string $email): User
    {
        $baseName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $googleUser->getNickname());

        if (! is_string($baseName) || strlen($baseName) < self::MIN_USERNAME_LENGTH) {
            $emailPrefix = explode('@', $email)[0];
            $baseName = preg_replace('/[^A-Za-z0-9_]/', '', $emailPrefix);
        }

        if (! is_string($baseName) || strlen($baseName) < self::MIN_USERNAME_LENGTH) {
            $baseName = 'user' . random_int(100, 999);
        }

        $username = substr($baseName, 0, self::MAX_USERNAME_LENGTH);
        $discriminator = $this->discriminatorService->generateUniqueFor($username);
        $displayName = $googleUser->getName();

        if (! is_string($displayName) || trim($displayName) === '') {
            $displayName = $username;
        }

        return User::create([
            'username' => $username,
            'discriminator' => $discriminator,
            'display_name' => $displayName,
            'email' => $email,
            'password' => Hash::make(Str::random(self::RANDOM_PASSWORD_LENGTH)),
            'google_id' => (string) $googleUser->getId(),
            'avatar_path' => $googleUser->getAvatar(),
            'presence_status' => PresenceStatus::Online,
            'last_active_at' => now(),
        ]);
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

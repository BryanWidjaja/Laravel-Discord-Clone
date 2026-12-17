<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\User;
use App\Services\DiscriminatorService;
use App\Services\FileCleanupService;
use App\Services\ServerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserSettingsController extends Controller
{
    private const SECURITY_VERIFIED_KEY = 'settings_password_security_verified';

    public function __construct(
        private readonly ServerService $serverService,
        private readonly DiscriminatorService $discriminatorService,
        private readonly FileCleanupService $fileCleanupService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedServersCount = $user->ownedServers()->count();
        $servers = $user->servers()->orderBy('server_members.id')->get();

        return view('settings.index', [
            'user' => $user,
            'servers' => $servers,
            'ownedServersCount' => $ownedServersCount,
            'securityVerified' => $this->canChangePassword($request)
        ]);
    }

    public function language(Request $request): View
    {
        $user = $request->user();
        $servers = $user->servers()->orderBy('server_members.id')->get();

        return view('settings.language', [
            'user' => $user,
            'servers' => $servers,
            'locales' => Locale::cases(),
            'activeLocale' => Locale::current()
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_.\-]+$/'],
            'display_name' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:500'],
            'cropped_avatar' => ['nullable', 'string'],
            'cropped_banner' => ['nullable', 'string'],
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean']
        ]);

        $newUsername = trim($validated['username']);
        $trimmedDisplayName = null;
        $trimmedBio = null;

        if ($validated['display_name'] !== null) {
            $trimmedDisplayName = trim($validated['display_name']);
        }

        if ($validated['bio'] !== null) {
            $trimmedBio = trim($validated['bio']);
        }

        $payload = [
            'username' => $newUsername,
            'display_name' => $trimmedDisplayName,
            'bio' => $trimmedBio
        ];

        if ($newUsername !== $user->username && $this->hasUsernameCollision($user, $newUsername)) {
            $discriminator = $this->discriminatorService->generateUniqueFor($newUsername);
            $payload['discriminator'] = $discriminator;
        }

        $payload += $this->imagePayload($request, $validated, 'avatar', 'avatars');
        $payload += $this->imagePayload($request, $validated, 'banner', 'banners');

        $replacedImagePaths = $this->fileCleanupService->replacedImagePaths($user, $payload);
        $user->update($payload);
        $this->fileCleanupService->deleteStoredImages($replacedImagePaths);

        return back()->with('status', __('settings.profile.updated'));
    }

    private function hasUsernameCollision(User $user, string $newUsername): bool
    {
        return User::query()
            ->where('username', $newUsername)
            ->where('discriminator', $user->discriminator)
            ->where('id', '!=', $user->id)
            ->exists();
    }

    private function imagePayload(
        Request $request,
        array $validated,
        string $field,
        string $directory
    ): array {
        $pathColumn = $field . '_path';

        if ($request->boolean('remove_' . $field)) {
            return [$pathColumn => null];
        }

        if (empty($validated['cropped_' . $field])) {
            return [];
        }

        $storedPath = $this->serverService->storeBase64Image(
            $validated['cropped_' . $field],
            $directory
        );

        if ($storedPath === null) {
            return [];
        }

        return [$pathColumn => $storedPath];
    }

    public function verifySecurity(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'security_answer' => ['required', 'string']
        ]);

        $user = $request->user();

        if ($user->security_answer_hash === null) {
            return back()->withErrors([
                'security_answer' => __('settings.security.not_configured')
            ]);
        }

        $normalized = strtolower(trim($validated['security_answer']));

        if (! Hash::check($normalized, $user->security_answer_hash)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'INVALID_SECURITY_ANSWER',
                        'message' => __('settings.security.answer_mismatch_json'),
                        'details' => []
                    ]
                ], 422);
            }

            return back()->withErrors([
                'security_answer' => __('settings.security.answer_incorrect')
            ]);
        }

        $request->session()->put(self::SECURITY_VERIFIED_KEY, true);

        if ($request->expectsJson()) {
            return response()->json(['verified' => true]);
        }

        return back()->with('status', __('settings.security.answer_verified'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        if (! $this->canChangePassword($request)) {
            return back()->withErrors([
                'password' => __('settings.security.verify_before_change')
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed']
        ]);

        $user = $request->user();

        if (is_string($user->password) && Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => __('settings.security.password_same')
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password'])
        ]);

        $request->session()->forget(self::SECURITY_VERIFIED_KEY);

        return back()->with('status', __('settings.security.password_updated'));
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->ownedServers()->exists()) {
            return back()->withErrors([
                'delete_account' => __('settings.delete_account.owns_servers_error')
            ]);
        }

        $this->confirmAccountDeletion($request, $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->fileCleanupService->deleteStoredImages([$user->avatar_path, $user->banner_path]);
        $user->delete();

        return redirect()
            ->route('login')
            ->with('status', __('settings.delete_account.deleted'));
    }

    private function confirmAccountDeletion(Request $request, User $user): void
    {
        if ($user->google_id === null) {
            $request->validate([
                'current_password' => ['required', 'current_password']
            ]);

            return;
        }

        $request->validate(
            ['confirm_username' => ['required', Rule::in([$user->username])]],
            ['confirm_username.in' => __('settings.delete_account.username_mismatch')]
        );
    }

    private function canChangePassword(Request $request): bool
    {
        if ($request->user()->security_answer_hash === null) {
            return true;
        }

        return (bool) $request->session()->get(self::SECURITY_VERIFIED_KEY, false);
    }
}

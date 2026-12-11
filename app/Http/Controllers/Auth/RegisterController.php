<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PresenceStatus;
use App\Enums\SecurityQuestion;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DiscriminatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    private const SESSION_KEY = 'register_step_one';

    public function __construct(private readonly DiscriminatorService $discriminatorService)
    {
    }

    public function showStepOne(Request $request): View
    {
        $draft = $request->session()->get(self::SESSION_KEY, []);

        return view('auth.register-step-1', [
            'draft' => $draft
        ]);
    }

    public function storeStepOne(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_.\-]+$/'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed']
        ]);

        $request->session()->put(self::SESSION_KEY, [
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['email'])),
            'password_hash' => Hash::make($validated['password'])
        ]);

        return redirect()->route('register.step2');
    }

    public function showStepTwo(Request $request): View|RedirectResponse
    {
        $draft = $request->session()->get(self::SESSION_KEY);

        $isDraftComplete = is_array($draft)
            && isset($draft['username'], $draft['email'], $draft['password_hash']);

        if (! $isDraftComplete) {
            return redirect()
                ->route('register')
                ->withErrors(['username' => 'Please complete Step 1 before continuing.']);
        }

        return view('auth.register-step-2', [
            'draft' => $draft,
            'securityQuestions' => SecurityQuestion::values()
        ]);
    }

    public function storeStepTwo(Request $request): RedirectResponse
    {
        $draft = $request->session()->get(self::SESSION_KEY);

        $isDraftComplete = is_array($draft)
            && isset($draft['username'], $draft['email'], $draft['password_hash']);

        if (! $isDraftComplete) {
            return redirect()
                ->route('register')
                ->withErrors([
                    'username' => 'Your registration session expired. Please start again.'
                ]);
        }

        $validated = $request->validate([
            'security_question' => ['required', 'string', Rule::in(SecurityQuestion::values())],
            'security_answer' => ['required', 'string', 'min:2', 'max:120']
        ]);

        $emailExists = User::query()
            ->where('email', $draft['email'])
            ->exists();

        if ($emailExists) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('register')
                ->withErrors(['email' => 'That email address is already registered.']);
        }

        $discriminator = $this->discriminatorService->generateUniqueFor($draft['username']);
        $normalizedAnswer = strtolower(trim($validated['security_answer']));

        $user = User::create([
            'username' => $draft['username'],
            'discriminator' => $discriminator,
            'display_name' => $draft['username'],
            'email' => $draft['email'],
            'password' => $draft['password_hash'],
            'security_question' => $validated['security_question'],
            'security_answer_hash' => Hash::make($normalizedAnswer),
            'presence_status' => PresenceStatus::Online,
            'last_active_at' => now()
        ]);

        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('status', 'Welcome to Discord, ' . $user->handle() . '!');
    }
}

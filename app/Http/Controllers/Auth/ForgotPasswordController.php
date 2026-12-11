<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    private const USER_SESSION_KEY = 'recovery_user_id';

    private const VERIFIED_SESSION_KEY = 'recovery_security_verified';

    public function show(Request $request): View
    {
        $step = 1;
        $user = null;
        $userId = $request->session()->get(self::USER_SESSION_KEY);
        $isVerified = (bool) $request->session()->get(self::VERIFIED_SESSION_KEY, false);

        if (is_int($userId)) {
            $user = User::query()->find($userId);

            if ($user !== null) {
                $step = 2;

                if ($isVerified) {
                    $step = 3;
                }
            }
        }

        return view('auth.forgot-password', [
            'step' => $step,
            'recoveryUser' => $user
        ]);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email']
        ]);

        $user = User::query()
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        if ($user === null) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'No account was found with that email address.']);
        }

        if ($user->security_question === null || $user->security_answer_hash === null) {
            return back()
                ->withInput()
                ->withErrors([
                    'email' => 'This account has no security question. '
                        . 'If you signed up with Google, use Sign in with Google.'
                ]);
        }

        $request->session()->put(self::USER_SESSION_KEY, $user->id);
        $request->session()->put(self::VERIFIED_SESSION_KEY, false);

        return redirect()->route('password.request');
    }

    public function verifySecurity(Request $request): RedirectResponse
    {
        $userId = $request->session()->get(self::USER_SESSION_KEY);

        if (! is_int($userId)) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'security_answer' => ['required', 'string']
        ]);

        $user = User::query()->find($userId);

        if ($user === null || $user->security_answer_hash === null) {
            $request->session()->forget([self::USER_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

            return redirect()->route('password.request');
        }

        $normalizedAnswer = strtolower(trim($validated['security_answer']));

        if (! Hash::check($normalizedAnswer, $user->security_answer_hash)) {
            return back()->withErrors([
                'security_answer' => 'The security answer does not match our records.'
            ]);
        }

        $request->session()->put(self::VERIFIED_SESSION_KEY, true);

        return redirect()->route('password.request');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $userId = $request->session()->get(self::USER_SESSION_KEY);
        $isVerified = (bool) $request->session()->get(self::VERIFIED_SESSION_KEY, false);

        if (! is_int($userId) || ! $isVerified) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed']
        ]);

        $user = User::query()->find($userId);

        if ($user === null) {
            $request->session()->forget([self::USER_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

            return redirect()->route('password.request');
        }

        if (is_string($user->password) && Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Your new password must be different from your current password.'
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password'])
        ]);

        $request->session()->forget([self::USER_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

        return redirect()
            ->route('login')
            ->with('status', 'Your password has been reset. You can now log in.');
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget([self::USER_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

        return redirect()->route('password.request');
    }
}

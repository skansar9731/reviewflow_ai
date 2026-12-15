<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleAuthService $googleAuth): RedirectResponse
    {
        if (! $googleAuth->isConfigured()) {
            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in is not configured yet. Please use email and password.');
        }

        $auth = $googleAuth->createAuthorizationRequest();
        $request->session()->put('google_auth_state', $auth['state']);

        return redirect()->away($auth['url']);
    }

    public function callback(Request $request, GoogleAuthService $googleAuth): RedirectResponse
    {
        if ($request->filled('error')) {
            $request->session()->forget('google_auth_state');

            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in was cancelled or denied.');
        }

        $expectedState = (string) $request->session()->pull('google_auth_state', '');
        $providedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || $providedState === '' || ! hash_equals($expectedState, $providedState) || $code === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Invalid or expired Google sign-in state. Please try again.');
        }

        try {
            $profile = $googleAuth->exchangeCodeAndGetUserInfo($code);
        } catch (Throwable $e) {
            Log::warning('Google OAuth login callback failed.', [
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in could not be completed. Please try again.');
        }

        if (! $profile['email_verified']) {
            return redirect()
                ->route('login')
                ->with('error', 'Your Google email address must be verified before signing in.');
        }

        $user = User::query()
            ->where('google_id', $profile['sub'])
            ->first();

        if (! $user) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$profile['email']])
                ->first();

            if ($user) {
                if ($user->google_id !== null && $user->google_id !== $profile['sub']) {
                    return redirect()
                        ->route('login')
                        ->with('error', 'This email is already linked to a different Google account.');
                }

                $user->forceFill([
                    'google_id' => $profile['sub'],
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            } else {
                if (! config('reviewflow.allow_public_registration', true)) {
                    return redirect()
                        ->route('login')
                        ->with('error', 'New account registration is currently disabled.');
                }

                // Never allow Google OAuth to auto-provision a Super Admin account.
                $superAdminEmails = array_map('strtolower', config('reviewflow.super_admin_emails', []));
                if (in_array($profile['email'], $superAdminEmails, true)) {
                    return redirect()
                        ->route('login')
                        ->with('error', 'Administrative accounts cannot be auto-provisioned via Google sign-in.');
                }

                $user = User::create([
                    'name' => $profile['name'],
                    'email' => $profile['email'],
                    'google_id' => $profile['sub'],
                    'password' => Hash::make(Str::random(40)),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}

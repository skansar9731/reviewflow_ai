<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            Log::error('Password reset email transport failed.', [
                'exception' => $e::class,
            ]);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Unable to send the password reset email right now. Please try again shortly or contact care@gsmdigitalsolutions.com.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
        }

        // Never disclose whether an email address is registered.
        return back()->with(
            'status',
            'If an account exists for that email address, we have sent a password reset link.'
        );
    }
}


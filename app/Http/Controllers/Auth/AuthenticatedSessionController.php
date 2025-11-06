<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Mail\LoginNotification;
use App\Mail\OtpVerificationMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        if ($user && $user->requiresOtpVerification() && ! $user->hasVerifiedAccount()) {
            Auth::logout();

            $otpCode = $user->generateOtp(purpose: 'verification');

            if ($otpCode !== '') {
                Mail::to($user->email)->send(
                    new OtpVerificationMail($otpCode, $user->otp_expires_at, 'verification')
                );
            }

            $request->session()->put('otp_pending_email', $user->email);

            return redirect()->route('otp.verify.notice')
                ->withErrors([
                    'email' => 'Please enter the verification code we emailed to finish activating your account.',
                ])
                ->with('status', 'We sent a fresh verification code to '.$user->email.'.');
        }

        $request->session()->regenerate();

        if ($user) {
            try {
                Mail::to($user->email)->send(
                    new LoginNotification($user, $request->ip())
                );
            } catch (Throwable $exception) {
                Log::warning('Login notification email failed to send.', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()->intended(route('pos'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

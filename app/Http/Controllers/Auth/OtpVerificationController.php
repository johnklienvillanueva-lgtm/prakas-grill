<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.verify-otp', [
            'email' => old('email', $request->session()->get('otp_pending_email')),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = User::where('email', $request->input('email'))->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'We could not find a user with that email address.',
            ])->withInput();
        }

        if ($user->hasVerifiedAccount()) {
            return redirect()->route('login')
                ->with('status', 'Your account is already verified. Please sign in.');
        }

        if ($user->otpExpired() || ! $user->otpPurposeMatches('verification')) {
            $this->sendOtp($user);

            return back()->withErrors([
                'code' => 'That code has expired. We emailed you a new one.',
            ])->with('status', 'We just sent a new verification code to '.$user->email.'.')
              ->withInput(['email' => $user->email]);
        }

        if (! $user->otpIsValid($request->input('code'), 'verification')) {
            return back()->withErrors([
                'code' => 'The verification code you entered is invalid.',
            ])->withInput();
        }

        $user->markAsVerified();

        Auth::login($user);

        $request->session()->forget('otp_pending_email');

        return redirect()->intended(route('pos'))
            ->with('status', 'Thanks! Your account is verified and you are now signed in.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->input('email'))->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'We could not find a user with that email address.',
            ])->withInput();
        }

        if ($user->hasVerifiedAccount()) {
            return redirect()->route('login')
                ->with('status', 'Your account is already verified. Please sign in.');
        }

        $this->sendOtp($user);

        $request->session()->put('otp_pending_email', $user->email);

        return back()->with('status', 'We sent a new verification code to '.$user->email.'.')
            ->withInput(['email' => $user->email]);
    }

    protected function sendOtp(User $user): void
    {
        if (! $user->requiresOtpVerification()) {
            $user->markAsVerified();

            return;
        }

        $otpCode = $user->generateOtp(purpose: 'verification');

        if ($otpCode === '') {
            return;
        }

        Mail::to($user->email)->send(
            new OtpVerificationMail($otpCode, $user->otp_expires_at, 'verification')
        );
    }
}

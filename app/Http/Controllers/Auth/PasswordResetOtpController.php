<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetOtpController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.reset-password-otp', [
            'email' => old('email', $request->session()->get('password_reset_otp_email')),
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

        if ($user->otpExpired() || ! $user->otpPurposeMatches('reset')) {
            $this->sendOtp($user);

            return back()->withErrors([
                'code' => 'That code has expired. We emailed you a new one.',
            ])->with('status', 'We just sent a new verification code to '.$user->email.'.')
              ->withInput(['email' => $user->email]);
        }

        if (! $user->otpIsValid($request->input('code'), 'reset')) {
            return back()->withErrors([
                'code' => 'The verification code you entered is invalid.',
            ])->withInput();
        }

        $token = Password::createToken($user);

        $user->clearOtp();
        $request->session()->forget('password_reset_otp_email');

        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ])->with('status', 'Enter your new password below.');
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

        $this->sendOtp($user);

        $request->session()->put('password_reset_otp_email', $user->email);

        return back()->with('status', 'We sent a new verification code to '.$user->email.'.')
            ->withInput(['email' => $user->email]);
    }

    protected function sendOtp(User $user): void
    {
        $otpCode = $user->generateOtp(purpose: 'reset');

        if ($otpCode === '') {
            return;
        }

        Mail::to($user->email)->send(
            new OtpVerificationMail($otpCode, $user->otp_expires_at, 'reset')
        );
    }
}

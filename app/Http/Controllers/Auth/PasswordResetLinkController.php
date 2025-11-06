<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $request->input('email');

        $user = User::where('email', $email)->first();

        if ($user) {
            $otpCode = $user->generateOtp(purpose: 'reset');

            Mail::to($user->email)->send(
                new OtpVerificationMail($otpCode, $user->otp_expires_at, 'reset')
            );

            $request->session()->put('password_reset_otp_email', $user->email);

            return redirect()->route('password.otp.notice')
                ->with('status', 'We sent a verification code to '.$user->email.'. Enter it below to continue.');
        }

        $request->session()->put('password_reset_otp_email', $email);

        return redirect()->route('password.otp.notice')
            ->with('status', 'If that email is registered, we just sent a verification code.');
    }
}

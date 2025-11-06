<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'cashier',
        ]);

        event(new Registered($user));

        if (! $user->requiresOtpVerification()) {
            Auth::login($user);

            return redirect()->intended(route('pos'));
        }

        $otpCode = $user->generateOtp(purpose: 'verification');

        if ($otpCode !== '') {
            Mail::to($user->email)->send(
                new OtpVerificationMail($otpCode, $user->otp_expires_at, 'verification')
            );
        }

        session()->put('otp_pending_email', $user->email);

        return redirect()->route('otp.verify.notice')
            ->with('status', 'We emailed a verification code to '.$user->email.'. Enter it below to unlock your account.');
    }
}

<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Confirm your reset request</h2>
        <p class="auth-text">
            We emailed a six-digit code to verify this password reset. Enter it below to receive your reset link.
        </p>
    </div>

    @if (session('status'))
        <div class="auth-alert">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.otp.verify') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="code">Verification code</label>
            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required>
            @error('code') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn primary block auth-submit">Verify code</button>
    </form>

    <form method="POST" action="{{ route('password.otp.resend') }}" class="auth-secondary-action">
        @csrf
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        <span>Didn't receive it?</span>
        <a href="#" onclick="event.preventDefault(); this.closest('form').submit();">Resend code</a>
    </form>

    <div class="auth-secondary-action">
        <span>Back to reminder?</span>
        <a href="{{ route('password.request') }}">Try again</a>
    </div>
</x-guest-layout>

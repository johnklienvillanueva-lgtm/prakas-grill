<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Reset your password</h2>
        <p class="auth-text">
            Enter your email and we'll send a verification code first. Once you confirm it, you'll receive the reset link.
        </p>
    </div>

    @if (session('status'))
        <div class="auth-alert">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn primary block auth-submit">Send reset link</button>
    </form>

    <div class="auth-secondary-action">
        <span>Changed your mind?</span>
        <a href="{{ route('login') }}">Back to login</a>
    </div>
</x-guest-layout>

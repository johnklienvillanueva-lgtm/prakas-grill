<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Confirm your password</h2>
        <p class="auth-text">For security reasons, please re-enter your password before completing this action.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn primary block auth-submit">Confirm password</button>
    </form>

    <div class="auth-secondary-action">
        <span>Need help?</span>
        <a href="{{ route('password.request') }}">Reset your password</a>
    </div>
</x-guest-layout>

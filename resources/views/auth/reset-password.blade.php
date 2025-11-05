<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Set a new password</h2>
        <p class="auth-text">Choose a fresh password to secure your Prakas Grill account.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="auth-form">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" placeholder="you@prakasgrill.com">
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="password">New password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Minimum 8 characters">
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repeat password">
            @error('password_confirmation') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn primary block auth-submit">Reset password</button>
    </form>

    <div class="auth-secondary-action">
        <span>Remembered it?</span>
        <a href="{{ route('login') }}">Back to login</a>
    </div>
</x-guest-layout>

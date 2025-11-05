<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Create your Prakas Grill account</h2>
        <p class="auth-text">Invite cashiers or managers so they can operate the POS securely.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="e.g. Juan Dela Cruz">
            @error('name') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="team@prakasgrill.com">
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Minimum 8 characters">
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repeat password">
            @error('password_confirmation') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn primary block auth-submit">Create account</button>
    </form>

    <div class="auth-footer">
        <span>Already registered?</span>
        <a href="{{ route('login') }}">Log in instead</a>
    </div>
</x-guest-layout>

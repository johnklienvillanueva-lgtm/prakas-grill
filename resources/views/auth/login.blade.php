<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Welcome back</h2>
        <p class="auth-text">Sign in to manage orders, inventory, and sales at Prakas Grill.</p>
    </div>

    @if (session('status'))
        <div class="auth-alert">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@prakasgrill.com">
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror
        </div>

        <div class="auth-actions">
            <label class="auth-remember" for="remember_me">
                <input id="remember_me" type="checkbox" name="remember">
                <span>Remember me</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <button type="submit" class="btn primary block auth-submit">Log in</button>
    </form>

    <div class="auth-footer">
        <span>Need an account?</span>
        <a href="{{ route('register') }}">Create one for your team</a>
    </div>
</x-guest-layout>

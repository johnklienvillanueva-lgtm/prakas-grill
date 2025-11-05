<x-guest-layout>
    <div class="auth-header">
        <h2 class="auth-title">Verify your email address</h2>
        <p class="auth-text">We’ve sent a verification link to your inbox. Confirm it to unlock all Prakas Grill features.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="auth-alert">
            A fresh verification link is on its way! Check the email you used during registration.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="auth-form">
        @csrf
        <button type="submit" class="btn primary block auth-submit">Resend verification email</button>
    </form>

    <hr class="auth-divider">

    <form method="POST" action="{{ route('logout') }}" class="auth-form">
        @csrf
        <button type="submit" class="btn ghost block auth-submit">Log out</button>
    </form>
</x-guest-layout>

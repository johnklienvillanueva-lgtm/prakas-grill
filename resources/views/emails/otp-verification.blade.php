<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $purpose === 'reset' ? 'Confirm your password reset' : 'Verify your account' }}</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px; }
        .container { max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08); }
        h1 { margin-top: 0; font-size: 22px; }
        p { line-height: 1.6; margin: 16px 0; }
        .code { font-size: 32px; letter-spacing: 12px; font-weight: bold; text-align: center; color: #2563eb; margin: 24px 0; }
        .footer { margin-top: 24px; font-size: 12px; color: #475569; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    @if ($purpose === 'reset')
        <h1>Confirm your password reset</h1>
        <p>Enter the six-digit code below to prove this password reset request came from you.</p>
    @else
        <h1>Verify your Prakas Grill account</h1>
        <p>Enter the six-digit code below to activate your account and access the POS.</p>
    @endif

    <div class="code">{{ implode(' ', str_split($code)) }}</div>

    <p>This code expires at {{ $expiresAt->timezone(config('app.timezone'))->format('g:i A') }}.</p>
    @if ($purpose === 'reset')
        <p>If you didn’t try to reset your password, you can ignore this email.</p>
    @else
        <p>If you did not create an account, you can ignore this email.</p>
    @endif

    <div class="footer">
        <p>Thanks,<br>{{ config('app.name') }} Team</p>
    </div>
</div>
</body>
</html>

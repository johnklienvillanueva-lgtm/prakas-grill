@php
    $displayName = $user->name ?: $user->email;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login notification</title>
    <style>
        body { font-family: Arial, sans-serif; color: #1f2933; background-color: #f8fafc; padding: 24px; }
        .container { max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 24px; box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08); }
        h1 { font-size: 20px; margin-bottom: 16px; }
        p { margin: 12px 0; line-height: 1.5; }
        .meta { background: #f1f5f9; border-radius: 6px; padding: 12px 16px; font-size: 14px; }
        .meta strong { display: inline-block; width: 120px; }
        .footer { margin-top: 24px; font-size: 12px; color: #475569; }
    </style>
</head>
<body>
<div class="container">
    <h1>Hi {{ $displayName }},</h1>

    <p>Your account just signed in to {{ config('app.name') }}.</p>

    <div class="meta">
        <p><strong>When:</strong> {{ $loggedInAt->timezone(config('app.timezone'))->toDayDateTimeString() }}</p>
        <p><strong>IP address:</strong> {{ $ipAddress }}</p>
    </div>

    <p>If this was you, no further action is needed. If you didn’t perform this sign in, please reset your password right away.</p>

    <div class="footer">
        <p>Thanks,<br>{{ config('app.name') }} Team</p>
    </div>
</div>
</body>
</html>

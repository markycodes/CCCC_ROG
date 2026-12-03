<!DOCTYPE html>
<html lang="en">
<body style="margin: 0; padding: 32px 16px; background: #f5f5f8; color: #303144; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 0 auto; padding: 32px; border: 1px solid #e8e8ee; border-radius: 12px; background: #ffffff;">
        <p style="margin: 0 0 8px; color: #8c5a35; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">{{ config('app.name') }}</p>
        <h1 style="margin: 0 0 18px; font-size: 24px;">Reset your password</h1>
        <p>Hello {{ $user->name }},</p>
        <p>We received a request to reset the password for your account. Use the button below to choose a new password.</p>
        <p style="margin: 28px 0;">
            <a href="{{ $resetUrl }}" style="display: inline-block; padding: 12px 18px; border-radius: 8px; background: #a64e23; color: #ffffff; font-weight: 700; text-decoration: none;">Reset password</a>
        </p>
        <p>This link expires in {{ $expiresInMinutes }} minutes. If you did not request a password reset, you can ignore this email.</p>
        <p style="color: #777888; font-size: 12px; line-height: 1.6;">If the button does not work, copy and paste this link into your browser:<br><a href="{{ $resetUrl }}" style="color: #8c5a35; overflow-wrap: anywhere;">{{ $resetUrl }}</a></p>
    </main>
</body>
</html>

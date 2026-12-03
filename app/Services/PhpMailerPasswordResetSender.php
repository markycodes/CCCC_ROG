<?php

namespace App\Services;

use App\Exceptions\PasswordResetMailException;
use App\Models\User;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerPasswordResetSender
{
    public function send(User $user, string $token): void
    {
        $smtp = config('mail.mailers.smtp');
        $from = config('mail.from');

        if (! is_array($smtp) || ! is_array($from)) {
            throw new PasswordResetMailException('SMTP configuration is incomplete.');
        }

        $host = $smtp['host'] ?? null;
        $port = filter_var($smtp['port'] ?? null, FILTER_VALIDATE_INT);
        $fromAddress = $from['address'] ?? null;
        $fromName = $from['name'] ?? null;
        $username = $smtp['username'] ?? null;
        $password = $smtp['password'] ?? null;
        $scheme = $smtp['scheme'] ?? null;
        $timeout = $smtp['timeout'] ?? null;

        if (
            ! is_string($host) || trim($host) === ''
            || $port === false || $port < 1
            || ! is_string($fromAddress) || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($fromName)
            || ($username !== null && ! is_string($username))
            || ($password !== null && ! is_string($password))
            || ($scheme !== null && ! is_string($scheme))
            || ($timeout !== null && (! is_numeric($timeout) || (int) $timeout < 1))
        ) {
            throw new PasswordResetMailException('SMTP configuration is incomplete or invalid.');
        }

        $username = trim($username ?? '');
        $hasUsername = $username !== '';
        $hasPassword = ($password ?? '') !== '';

        if ($hasUsername !== $hasPassword) {
            throw new PasswordResetMailException('Both SMTP username and password must be configured together.');
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = trim($host);
        $mailer->Port = $port;
        $mailer->SMTPAuth = $hasUsername;
        $mailer->Timeout = $timeout === null ? 10 : (int) $timeout;
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;

        if ($hasUsername) {
            $mailer->Username = $username;
            $mailer->Password = $password;
        }

        $scheme = strtolower(trim($scheme ?? ''));

        if (in_array($scheme, ['smtp', 'tls'], true)) {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif (in_array($scheme, ['smtps', 'ssl'], true)) {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($scheme !== '') {
            throw new PasswordResetMailException('The configured SMTP scheme is not supported.');
        }

        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);
        $expiresInMinutes = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60
        );

        $mailer->isHTML(true);
        $mailer->Subject = 'Reset your '.config('app.name').' password';
        $mailer->Body = view('emails.auth.password-reset', [
            'user' => $user,
            'resetUrl' => $resetUrl,
            'expiresInMinutes' => $expiresInMinutes,
        ])->render();
        $mailer->AltBody = implode("\n\n", [
            'Use the following link to reset your password:',
            $resetUrl,
            "This link expires in {$expiresInMinutes} minutes. If you did not request a password reset, you can ignore this email.",
        ]);

        try {
            $mailer->setFrom($fromAddress, $fromName);
            $mailer->addAddress($user->getEmailForPasswordReset(), $user->name);
            $mailer->send();
        } catch (PHPMailerException $exception) {
            throw new PasswordResetMailException('PHPMailer could not deliver the password reset email.', 0, $exception);
        }
    }
}

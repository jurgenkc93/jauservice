<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

final class MailDiagnostics
{
    // Only return stable codes. SMTP errors may contain credentials or personal data.
    public static function configurationError(): ?string
    {
        $mailer = config('mail.default');
        if (in_array($mailer, ['log', 'array', 'failover'], true)) {
            return 'mailer_'.$mailer;
        }
        $smtp = config('mail.mailers.smtp', []);
        if ($mailer !== 'smtp' || ($smtp['transport'] ?? null) !== 'smtp' || filled($smtp['url'] ?? null)) {
            return 'mailer_unknown';
        }

        $fields = $smtp + ['from_address' => config('mail.from.address'), 'from_name' => config('mail.from.name')];
        foreach (['host', 'port', 'scheme', 'username', 'password', 'from_address', 'from_name'] as $field) {
            $value = $fields[$field] ?? null;
            if ((! is_string($value) && ! ($field === 'port' && is_int($value)))
                || blank($value) || preg_match('/^\s*(?:\{\{.*\}\}|\$\{.*\})\s*$/', (string) $value)) {
                return 'smtp_missing_'.$field;
            }
        }
        if ($smtp['host'] !== 'smtp.hostinger.com') {
            return 'smtp_invalid_host';
        }
        if ((string) $smtp['port'] !== '465' || $smtp['scheme'] !== 'smtps' || ! extension_loaded('openssl')) {
            return 'smtp_invalid_transport';
        }
        if (! filter_var($fields['from_address'], FILTER_VALIDATE_EMAIL) || preg_match('/[[:cntrl:]]/', $fields['from_name'])) {
            return 'smtp_invalid_from';
        }

        return null;
    }

    public static function failure(Throwable $exception): string
    {
        $code = $exception->getCode();
        $reason = strtolower($exception->getMessage());

        return match (true) {
            Str::contains($reason, ['sender ', 'mail from', 'from address', 'relaying disallowed', 'send as']),
            $code === 553 && ! Str::contains($reason, ['recipient', 'rcpt to']) => 'smtp_sender_rejected',
            in_array($code, [534, 535, 538], true),
            $code === 530 && ! str_contains($reason, 'starttls'),
            Str::contains($reason, ['authenticat', 'invalid credentials']) => 'smtp_authentication',
            Str::contains($reason, ['getaddrinfo', 'name resolution', 'host is unknown']) => 'smtp_dns',
            Str::contains($reason, ['timed out', 'timeout']) => 'smtp_timeout',
            str_contains($reason, 'connection refused') => 'smtp_refused',
            Str::contains($reason, ['tls', 'certificate', 'ssl operation']) => 'smtp_tls',
            $exception instanceof TransportExceptionInterface && ($code === 0 || $code === 421),
            Str::contains($reason, ['connect', 'socket']) => 'smtp_connection',
            $exception instanceof \InvalidArgumentException => 'mail_configuration',
            $exception instanceof TransportExceptionInterface => 'smtp_rejected',
            default => 'mail_error',
        };
    }
}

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
        if (! is_string($mailer) || ! isset(config('mail.mailers')[$mailer])) {
            return 'mailer_unknown';
        }
        if ($mailer !== 'smtp' || filled(config('mail.mailers.smtp.url'))) {
            return null;
        }

        $smtp = config('mail.mailers.smtp');
        $from = config('mail.from.address');
        $fields = ['host', 'port', 'scheme'];
        if (! empty($smtp['require_tls']) || in_array((int) ($smtp['port'] ?? 0), [465, 587], true)) {
            $fields = [...$fields, 'username', 'password'];
        }
        foreach ($fields as $field) {
            $value = $smtp[$field] ?? null;
            if (blank($value) || preg_match('/^\s*(?:\{\{.*\}\}|\$\{.*\})\s*$/', (string) $value)) {
                return 'smtp_missing_'.$field;
            }
        }
        if (! filter_var($smtp['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && ! filter_var($smtp['host'], FILTER_VALIDATE_IP)) {
            return 'smtp_invalid_host';
        }
        if (! filter_var($from, FILTER_VALIDATE_EMAIL) || $from === 'hello@example.com') {
            return 'smtp_invalid_from';
        }
        $port = (int) $smtp['port'];
        if (! in_array($smtp['scheme'], ['smtp', 'smtps'], true)
            || ($port === 587 && $smtp['scheme'] !== 'smtp')
            || ($port === 465 && $smtp['scheme'] !== 'smtps')
            || $port < 1 || $port > 65535) {
            return 'smtp_invalid_transport';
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

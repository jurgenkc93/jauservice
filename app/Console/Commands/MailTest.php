<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class MailTest extends Command
{
    protected $signature = 'mail:test {destinatario? : Dirección que recibirá un mensaje real}';

    protected $description = 'Comprueba la configuración y envía un mensaje de prueba por SMTP';

    private const AUTHENTICATION = 3;

    private const CONNECTION = 4;

    private const SENDER = 5;

    public function handle(): int
    {
        $recipient = trim((string) $this->argument('destinatario'));
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indica un único destinatario con una dirección de correo válida.');

            return self::INVALID;
        }

        if (! $this->checkConfiguration()) {
            return self::INVALID;
        }

        try {
            $sent = Mail::mailer('smtp')->raw(
                'Este mensaje confirma el envío de prueba desde JauService.',
                fn (Message $message) => $message->to($recipient)->subject('Prueba de correo de JauService')
            );
        } catch (Throwable $exception) {
            return $this->deliveryFailure($exception);
        }

        if (! $sent) {
            $this->error('El envío fue cancelado antes de recibir la confirmación SMTP.');

            return self::FAILURE;
        }

        $this->info('El servidor SMTP aceptó el mensaje de prueba. Revisa la bandeja de entrada y el correo no deseado.');

        return self::SUCCESS;
    }

    private function checkConfiguration(): bool
    {
        $smtp = config('mail.mailers.smtp', []);
        $host = $smtp['host'] ?? '';
        $port = filter_var($smtp['port'] ?? null, FILTER_VALIDATE_INT);
        $scheme = $smtp['scheme'] ?? '';
        $from = config('mail.from.address');
        $name = config('mail.from.name');

        if (! empty($smtp['url'])) {
            $this->error('El diagnóstico requiere variables SMTP individuales. MAIL_URL puede sobrescribirlas.');

            return false;
        }

        // Never print unvalidated values such as a DSN containing credentials.
        $validHost = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($host, FILTER_VALIDATE_IP);
        $validFrom = filter_var($from, FILTER_VALIDATE_EMAIL) && $from !== 'hello@example.com';
        $this->line('Servidor: '.($validHost ? $host : 'inválido'));
        $this->line('Puerto: '.($port ?: 'inválido'));
        $this->line('Esquema: '.match ($scheme) {
            'smtp' => 'smtp (STARTTLS)',
            'smtps' => 'smtps (TLS implícito)',
            default => 'inválido',
        });
        $this->line('Remitente: '.($validFrom ? $from : 'sin configurar'));

        $errors = [];
        if (config('mail.default') !== 'smtp' || ($smtp['transport'] ?? null) !== 'smtp') {
            $errors[] = 'Selecciona smtp en ZOHO_MAILER o MAIL_MAILER.';
        }
        if (! $validHost || ! in_array([$port, $scheme], [[587, 'smtp'], [465, 'smtps']], true)) {
            $errors[] = 'Revisa el servidor y usa smtp con 587 o smtps con 465.';
        }
        if (! extension_loaded('openssl') || ($port === 587 && empty($smtp['require_tls']))) {
            $errors[] = 'Se requiere OpenSSL y una conexión con TLS obligatorio.';
        }
        if (! $validFrom || blank($name) || preg_match('/[\r\n]/', $name)) {
            $errors[] = 'Configura el nombre y una dirección de remitente autorizada.';
        }
        if (! is_string($smtp['username'] ?? null) || blank($smtp['username'])
            || ! is_string($smtp['password'] ?? null) || blank($smtp['password'])) {
            $errors[] = 'Configura el usuario SMTP y la contraseña de aplicación.';
        }
        foreach ($errors as $error) {
            $this->error('Configuración inválida. '.$error);
        }

        return $errors === [];
    }

    private function deliveryFailure(Throwable $exception): int
    {
        // Server responses can contain credentials. Only emit predefined messages.
        $code = $exception->getCode();
        $reason = strtolower($exception->getMessage());
        [$exit, $message] = match (true) {
            Str::contains($reason, ['sender ', 'mail from', 'from address', 'relaying disallowed', 'send as']),
            $code === 553 && ! Str::contains($reason, ['recipient', 'rcpt to']) => [self::SENDER, 'Remitente rechazado. Verifica que la cuenta pueda enviar desde esa dirección o alias.'],
            in_array($code, [534, 535, 538], true),
            $code === 530 && ! str_contains($reason, 'starttls'),
            Str::contains($reason, ['authenticat', 'invalid credentials']) => [self::AUTHENTICATION, 'Error de autenticación. Revisa el usuario y la contraseña de aplicación.'],
            $exception instanceof TransportExceptionInterface && ($code === 0 || $code === 421),
            Str::contains($reason, ['connect', 'tls', 'timed out', 'socket']) => [self::CONNECTION, 'Error de conexión. Revisa el servidor, el puerto, TLS y la salida de red.'],
            $exception instanceof \InvalidArgumentException => [self::INVALID, 'Configuración SMTP inválida. Revisa las variables y la caché.'],
            default => [self::FAILURE, 'El envío falló. Revisa el destinatario y las restricciones del servicio SMTP.'],
        };
        $this->error($message);

        return $exit;
    }
}

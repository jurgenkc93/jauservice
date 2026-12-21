<?php

namespace App\Console\Commands;

use App\Support\Audit;
use App\Support\MailDiagnostics;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

class MailTest extends Command
{
    protected $signature = 'mail:test {destinatario? : Dirección que recibirá un mensaje real}
        {--check : Comprueba la configuración y abre una sesión SMTP sin enviar mensajes}';

    protected $description = 'Comprueba la configuración y envía un mensaje de prueba por SMTP';

    private const AUTHENTICATION = 3;

    private const CONNECTION = 4;

    private const SENDER = 5;

    public function handle(): int
    {
        $recipient = trim((string) $this->argument('destinatario'));
        if (! $this->option('check') && ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indica un único destinatario con una dirección de correo válida.');

            return self::INVALID;
        }

        if (! $this->checkConfiguration()) {
            return self::INVALID;
        }

        try {
            if ($this->option('check')) {
                $transport = Mail::mailer('smtp')->getSymfonyTransport();
                if (! $transport instanceof EsmtpTransport) {
                    $this->error('No hay un transporte SMTP disponible para comprobar la conexión.');

                    return self::INVALID;
                }
                $transport->start();
                $transport->stop();
                $this->info('Sesión SMTP establecida y cerrada. No se envió ningún correo.');

                return self::SUCCESS;
            }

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
        $driver = config('mail.default');
        $this->line('Controlador: '.(in_array($driver, ['log', 'array', 'smtp', 'failover'], true) ? $driver : 'otro'));
        $this->line('Configuración en caché: '.(app()->configurationIsCached() ? 'sí' : 'no'));
        $this->line('Auditoría: '.(config('audit.enabled') ? 'activa' : 'desactivada'));
        $missing = array_diff(
            ['mailer', 'scheme', 'host', 'port', 'username', 'password', 'from_address', 'from_name'],
            config('mail.zoho_keys', [])
        );
        if ($missing) {
            $this->line('Variables sin valor de Zoho (se usa la alternativa de Laravel): '
                .implode(', ', array_map(fn ($key) => 'ZOHO_'.strtoupper($key), $missing)));
        }
        if ($reason = MailDiagnostics::configurationError()) {
            $this->error("[$reason] Revisa las variables de ejecución y su vínculo con la aplicación.");
            Audit::write('mail.test.configuration_failed', ['error_code' => $reason], 'warning');
        }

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

        return ! $reason && $errors === [];
    }

    private function deliveryFailure(Throwable $exception): int
    {
        $reason = MailDiagnostics::failure($exception);
        Audit::write('mail.test.failed', ['error_code' => $reason], 'warning');
        [$exit, $message] = match ($reason) {
            'smtp_sender_rejected' => [self::SENDER, 'Remitente rechazado. Verifica que la cuenta pueda enviar desde esa dirección o alias.'],
            'smtp_authentication' => [self::AUTHENTICATION, 'Error de autenticación. Revisa el usuario y la contraseña de aplicación.'],
            'smtp_dns', 'smtp_timeout', 'smtp_refused', 'smtp_tls', 'smtp_connection' => [self::CONNECTION, 'Error de conexión. Revisa el servidor, el puerto, TLS y la salida de red.'],
            'mail_configuration' => [self::INVALID, 'Configuración SMTP inválida. Revisa las variables y la caché.'],
            default => [self::FAILURE, 'El envío falló. Revisa el destinatario y las restricciones del servicio SMTP.'],
        };
        $this->error("[$reason] $message");

        return $exit;
    }
}

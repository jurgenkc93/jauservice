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
        {--send : Envía un mensaje real al destinatario indicado}
        {--check : Comprueba la configuración y abre una sesión SMTP sin enviar mensajes}';

    protected $description = 'Comprueba la sesión SMTP sin enviar correo salvo con --send';

    private const AUTHENTICATION = 3;

    private const CONNECTION = 4;

    private const SENDER = 5;

    public function handle(): int
    {
        $recipient = trim((string) $this->argument('destinatario'));
        $send = $this->option('send');
        if (($send && $this->option('check')) || (! $send && $recipient !== '')) {
            $this->error('Usa --check sin destinatario o --send con un destinatario.');

            return self::INVALID;
        }
        if ($send && ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indica un único destinatario con una dirección de correo válida.');

            return self::INVALID;
        }

        if (! $this->checkConfiguration()) {
            return self::INVALID;
        }

        try {
            if (! $send) {
                $transport = Mail::mailer('smtp')->getSymfonyTransport();
                if (! $transport instanceof EsmtpTransport) {
                    $this->error('No hay un transporte SMTP disponible para comprobar la conexión.');

                    return self::INVALID;
                }
                $transport->start();
                try {
                    // Symfony also starts sessions without AUTH. Only a 235 confirms authentication.
                    if (! preg_match('/^\[[^\]]+\] < 235[ \r\n]/m', $transport->getStream()->getDebug())) {
                        return $this->deliveryFailure(new \RuntimeException('SMTP authentication not confirmed', 535));
                    }
                } finally {
                    $transport->stop();
                }
                $this->info('Autenticación SMTP confirmada. No se envió ningún correo.');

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
        $this->line('Configuración en caché: '.(app()->configurationIsCached() ? 'sí' : 'no'));
        $this->line('Auditoría: '.(config('audit.enabled') ? 'activa' : 'desactivada'));
        if ($reason = MailDiagnostics::configurationError()) {
            $this->error("[$reason] Revisa MAIL_MAILER=smtp, smtp.hostinger.com, smtps/465, usuario, contraseña y remitente.");
            Audit::write('mail.test.configuration_failed', ['error_code' => $reason], 'warning');

            return false;
        }

        $this->line('Servidor: smtp.hostinger.com · Puerto: 465 · smtps (TLS implícito)');
        $this->line('Remitente: '.config('mail.from.address'));

        return true;
    }

    private function deliveryFailure(Throwable $exception): int
    {
        $reason = MailDiagnostics::failure($exception);
        Audit::write('mail.test.failed', ['error_code' => $reason], 'warning');
        [$exit, $message] = match ($reason) {
            'smtp_sender_rejected' => [self::SENDER, 'Remitente rechazado. Verifica que la cuenta pueda enviar desde esa dirección o alias.'],
            'smtp_authentication' => [self::AUTHENTICATION, 'Error de autenticación. Revisa el usuario y la contraseña del buzón.'],
            'smtp_dns', 'smtp_timeout', 'smtp_refused', 'smtp_tls', 'smtp_connection' => [self::CONNECTION, 'Error de conexión. Revisa el servidor, el puerto, TLS y la salida de red.'],
            'mail_configuration' => [self::INVALID, 'Configuración SMTP inválida. Revisa las variables y la caché.'],
            default => [self::FAILURE, 'El envío falló. Revisa el destinatario y las restricciones del servicio SMTP.'],
        };
        $this->error("[$reason] $message");

        return $exit;
    }
}

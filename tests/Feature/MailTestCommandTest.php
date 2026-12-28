<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class MailTestCommandTest extends TestCase
{
    private ArrayTransport $outbox;

    private string $output;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp', 'host' => 'smtp.hostinger.com', 'port' => 465,
                'scheme' => 'smtps', 'require_tls' => true,
                'username' => 'private-account', 'password' => 'test-only-secret',
            ],
            'mail.from' => ['address' => 'office@example.test', 'name' => 'Equipo'],
        ]);
        $this->outbox = new ArrayTransport;
        Mail::mailer('smtp')->setSymfonyTransport($this->outbox);
    }

    public function test_check_opens_and_closes_smtp_without_sending_a_message(): void
    {
        $transport = $this->mock(EsmtpTransport::class);
        $transport->shouldReceive('start')->once();
        $transport->shouldReceive('getStream->getDebug')->once()->andReturn("[time] < 235 2.7.0 OK\r\n");
        $transport->shouldReceive('stop')->once();
        $transport->shouldNotReceive('send');
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $this->assertSame(0, Artisan::call('mail:test', ['--check' => true]));
        $this->assertStringContainsString('No se envió ningún correo', Artisan::output());
    }

    public function test_default_check_rejects_a_session_without_authentication(): void
    {
        $transport = $this->mock(EsmtpTransport::class);
        $transport->shouldReceive('start')->once();
        $transport->shouldReceive('getStream->getDebug')->once()->andReturn("[time] < 250 OK\r\n");
        $transport->shouldReceive('stop')->once();
        $transport->shouldNotReceive('send');
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $this->assertSame(3, Artisan::call('mail:test'));
        $this->assertStringContainsString('smtp_authentication', Artisan::output());
    }

    public function test_recipient_alone_never_triggers_delivery(): void
    {
        $this->assertSame(2, Artisan::call('mail:test', ['destinatario' => 'recipient@example.test']));
        $this->assertCount(0, $this->outbox->messages());
    }

    public function test_check_detects_unresolved_coolify_reference_without_printing_it(): void
    {
        config(['mail.mailers.smtp.password' => '{{environment.MAIL_PASSWORD}}']);
        $this->assertSame(2, Artisan::call('mail:test', ['--check' => true]));
        $output = Artisan::output();
        $this->assertStringContainsString('smtp_missing_password', $output);
        $this->assertStringNotContainsString('{{environment.', $output);
        $this->assertCount(0, $this->outbox->messages());
    }

    public function test_command_uses_the_requested_recipient_and_global_sender(): void
    {
        $this->assertSame(0, $this->runDiagnostic());
        foreach (['smtp.hostinger.com', '465', 'smtps (TLS implícito)', 'office@example.test', 'aceptó'] as $expected) {
            $this->assertStringContainsString($expected, $this->output);
        }
        $message = $this->outbox->messages()->sole()->getOriginalMessage();
        $this->assertSame('office@example.test', $message->getFrom()[0]->getAddress());
        $this->assertSame('Equipo', $message->getFrom()[0]->getName());
        $this->assertSame('recipient@example.test', $message->getTo()[0]->getAddress());
        $this->assertSame('Prueba de correo de JauService', $message->getSubject());
    }

    public function test_command_rejects_invalid_recipient_and_settings_before_delivery(): void
    {
        $this->assertSame(2, $this->runDiagnostic('invalid'));
        $this->assertSame(2, $this->runDiagnostic("a@example.test\r\nBcc: b@example.test"));
        foreach ([
            'mail.default' => 'log', 'mail.mailers.smtp.password' => '',
            'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.scheme' => 'smtp',
            'mail.mailers.smtp.port' => 12345, 'mail.from.address' => 'invalid',
            'mail.mailers.smtp.host' => 'smtp://private-account:test-only-secret@local',
            'mail.mailers.smtp.url' => 'smtp://private-account:test-only-secret@local',
        ] as $key => $value) {
            $original = config($key);
            config([$key => $value]);
            $this->assertSame(2, $this->runDiagnostic(), $key);
            config([$key => $original]);
        }
        $this->assertCount(0, $this->outbox->messages());
    }

    public static function errors(): array
    {
        return [
            [535, 'Failed to authenticate on SMTP server', 3, 'autenticación'],
            [0, 'Unable to connect with STARTTLS', 4, 'conexión'],
            [530, 'Must issue a STARTTLS command first', 4, 'conexión'],
            [553, 'Relaying disallowed', 5, 'Remitente rechazado'],
            [550, 'Sender address rejected', 5, 'Remitente rechazado'],
            [550, 'User unknown', 1, 'destinatario'],
            [553, 'Recipient address rejected', 1, 'destinatario'],
        ];
    }

    #[DataProvider('errors')]
    public function test_failures_have_distinct_codes_without_leaking_details(int $code, string $reason, int $exit, string $summary): void
    {
        $transport = $this->mock(TransportInterface::class);
        $transport->shouldReceive('send')->once()->andThrow(
            new TransportException($reason.' private-account test-only-secret', $code)
        );
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $this->assertSame($exit, $this->runDiagnostic());
        $this->assertStringContainsString($summary, $this->output);
    }

    private function runDiagnostic(string $to = 'recipient@example.test'): int
    {
        $code = Artisan::call('mail:test', ['destinatario' => $to, '--send' => true]);
        $this->output = Artisan::output();
        $this->assertStringNotContainsString('private-account', $this->output);
        $this->assertStringNotContainsString('test-only-secret', $this->output);

        return $code;
    }
}

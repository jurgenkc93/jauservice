<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MailConfigurationTest extends TestCase
{
    private const MAIL = [
        'MAIL_MAILER' => 'smtp', 'MAIL_HOST' => 'smtp.hostinger.com',
        'MAIL_SCHEME' => 'smtps', 'MAIL_PORT' => '465',
        'MAIL_USERNAME' => 'legacy-user', 'MAIL_PASSWORD' => 'legacy-test',
        'MAIL_FROM_ADDRESS' => 'old@example.test', 'MAIL_FROM_NAME' => 'Anterior',
    ];

    public function test_hostinger_uses_implicit_tls_after_config_cache(): void
    {
        $mail = $this->cachedMail(self::MAIL + ['MAIL_URL' => 'smtp://old.example.test']);
        $this->assertSame('smtp', $mail['default']);
        $this->assertSame(['address' => 'old@example.test', 'name' => 'Anterior'], $mail['from']);
        $this->assertSame('smtps', $mail['mailers']['smtp']['scheme']);
        $transport = $this->transport($mail);
        $this->assertSame('smtp.hostinger.com', $transport->getStream()->getHost());
        $this->assertSame(465, $transport->getStream()->getPort());
        $this->assertSame('legacy-user', $transport->getUsername());
        $this->assertSame('legacy-test', $transport->getPassword());
        $this->assertTrue($transport->getStream()->isTLS());
    }

    public function test_local_default(): void
    {
        $this->assertSame('log', $this->cachedMail(['MAIL_MAILER' => 'null'])['default']);
    }

    private function transport(array $mail): EsmtpTransport
    {
        config(['mail' => $mail]);

        // Creating the Symfony transport does not open a socket.
        return Mail::mailer('smtp')->getSymfonyTransport();
    }

    private function cachedMail(array $variables): array
    {
        $cache = 'bootstrap/cache/mail-test-'.bin2hex(random_bytes(8)).'.php';
        $environment = $variables + [
            'APP_CONFIG_CACHE' => $cache, 'APP_ENV' => 'testing', 'AUDIT_LOG_ENABLED' => 'false',
            'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'MAIL_URL' => 'null',
        ];
        foreach (array_keys(self::MAIL) as $key) {
            $environment[$key] ??= 'null';
        }

        try {
            $process = new Process([PHP_BINARY, 'artisan', 'config:cache', '--env=example'], base_path(), $environment);
            $process->mustRun();

            return (require base_path($cache))['mail'];
        } finally {
            if (is_file(base_path($cache))) {
                unlink(base_path($cache));
            }
        }
    }
}

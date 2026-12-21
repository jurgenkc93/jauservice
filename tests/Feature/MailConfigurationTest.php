<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MailConfigurationTest extends TestCase
{
    private const MAIL = [
        'MAIL_MAILER' => 'smtp', 'MAIL_HOST' => 'legacy.example.test',
        'MAIL_SCHEME' => 'ssl', 'MAIL_PORT' => '465',
        'MAIL_USERNAME' => 'legacy-user', 'MAIL_PASSWORD' => 'legacy-test',
        'MAIL_FROM_ADDRESS' => 'old@example.test', 'MAIL_FROM_NAME' => 'Anterior',
    ];

    public function test_zoho_wins_per_setting_and_requires_starttls_after_config_cache(): void
    {
        $mail = $this->cachedMail([
            'ZOHO_MAILER' => ' SMTP ', 'ZOHO_HOST' => ' smtp.example.test ',
            'ZOHO_SCHEME' => ' STARTTLS ', 'ZOHO_PORT' => ' 587 ',
            'ZOHO_USERNAME' => 'test-user', 'ZOHO_PASSWORD' => 'test-secret',
            'ZOHO_FROM_ADDRESS' => 'team@example.test', 'ZOHO_FROM_NAME' => 'Equipo',
            'MAIL_MAILER' => 'log', 'MAIL_URL' => 'smtp://old.example.test:465',
        ] + self::MAIL);

        $this->assertSame('smtp', $mail['default']);
        $this->assertSame(['address' => 'team@example.test', 'name' => 'Equipo'], $mail['from']);
        $this->assertNull($mail['mailers']['smtp']['url']);
        $this->assertSame('smtp', $mail['mailers']['smtp']['scheme']);
        $transport = $this->transport($mail);
        $this->assertSame('smtp.example.test', $transport->getStream()->getHost());
        $this->assertSame(587, $transport->getStream()->getPort());
        $this->assertSame('test-user', $transport->getUsername());
        $this->assertSame('test-secret', $transport->getPassword());
        $this->assertTrue($transport->isAutoTls());
        $this->assertTrue($transport->isTlsRequired());
        $this->assertFalse($transport->getStream()->isTLS());
    }

    public function test_blank_zoho_settings_restore_laravel_variables_and_implicit_tls(): void
    {
        $mail = $this->cachedMail(self::MAIL);
        $this->assertSame('smtp', $mail['default']);
        $this->assertSame(['address' => 'old@example.test', 'name' => 'Anterior'], $mail['from']);
        $this->assertSame('smtps', $mail['mailers']['smtp']['scheme']);
        $transport = $this->transport($mail);
        $this->assertSame('legacy.example.test', $transport->getStream()->getHost());
        $this->assertSame(465, $transport->getStream()->getPort());
        $this->assertSame('legacy-user', $transport->getUsername());
        $this->assertSame('legacy-test', $transport->getPassword());
        $this->assertTrue($transport->getStream()->isTLS());
    }

    public function test_mixed_settings_and_local_default(): void
    {
        $mail = $this->cachedMail(['ZOHO_HOST' => 'new.example.test', 'MAIL_SCHEME' => 'null'] + self::MAIL);
        $this->assertSame('new.example.test', $mail['mailers']['smtp']['host']);
        $this->assertSame('legacy-user', $mail['mailers']['smtp']['username']);
        $this->assertSame('smtps', $mail['mailers']['smtp']['scheme']);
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
            $environment['ZOHO_'.substr($key, 5)] ??= ' ';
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

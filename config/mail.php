<?php

// Empty placeholders in .env.example must not mask Laravel's MAIL_* settings.
$zoho = array_filter([
    'mailer' => env('ZOHO_MAILER'),
    'scheme' => env('ZOHO_SCHEME'),
    'host' => env('ZOHO_HOST'),
    'port' => env('ZOHO_PORT'),
    'username' => env('ZOHO_USERNAME'),
    'password' => env('ZOHO_PASSWORD'),
], 'filled');

$fromAddress = trim((string) env('ZOHO_FROM_ADDRESS'));
$fromName = trim((string) env('ZOHO_FROM_NAME'));
$mailer = strtolower(trim((string) ($zoho['mailer'] ?? (env('MAIL_MAILER') ?: 'log'))));
$port = isset($zoho['port']) ? trim((string) $zoho['port']) : env('MAIL_PORT', 2525);
$scheme = strtolower(trim((string) ($zoho['scheme'] ?? env('MAIL_SCHEME'))));
$scheme = match ($scheme) {
    '', 'smtp', 'tls' => (string) $port === '465' ? 'smtps' : 'smtp',
    'starttls' => 'smtp',
    'ssl' => 'smtps',
    default => $scheme,
};

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => in_array($mailer, ['zoho', 'smtps'], true) ? 'smtp' : $mailer,

    // Presence only, so the diagnostic can identify missing runtime bindings after config:cache.
    'zoho_keys' => array_merge(
        array_keys($zoho),
        filled($fromAddress) ? ['from_address'] : [],
        filled($fromName) ? ['from_name'] : [],
    ),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => $scheme,
            // A legacy DSN would override explicitly supplied Zoho credentials.
            'url' => $zoho ? null : (env('MAIL_URL') ?: null),
            'host' => isset($zoho['host']) ? trim($zoho['host']) : env('MAIL_HOST', $zoho ? null : '127.0.0.1'),
            'port' => $port,
            'username' => isset($zoho['username']) ? trim($zoho['username']) : env('MAIL_USERNAME'),
            'password' => $zoho['password'] ?? env('MAIL_PASSWORD'),
            'require_tls' => $zoho !== [] || in_array((string) $port, ['587', '465'], true),
            'timeout' => 15,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => filled($fromAddress) ? $fromAddress : env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => filled($fromName) ? $fromName : env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],

];

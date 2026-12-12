<?php

// TEST_DB_* are intentionally separate from the application's DB_* and .env.
// The complete suite uses RefreshDatabase, which can recreate ONLY this test schema.
$database = getenv('TEST_DB_DATABASE') ?: '';
if (!preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/', $database)) {
    fwrite(STDERR, "Set TEST_DB_DATABASE to a dedicated empty database ending in _test or _testing.\n");
    exit(1);
}
$settings = [
    'APP_ENV'=>'testing', 'APP_CONFIG_CACHE'=>__DIR__.'/../tmp/mysql-test-config-does-not-exist.php',
    'DB_CONNECTION'=>'mysql', 'DB_DATABASE'=>$database, 'DB_URL'=>'', 'EXPECTED_TEST_DRIVER'=>'mysql',
    'DB_HOST'=>getenv('TEST_DB_HOST') ?: '127.0.0.1', 'DB_PORT'=>getenv('TEST_DB_PORT') ?: '3306',
    'DB_USERNAME'=>getenv('TEST_DB_USERNAME') ?: 'jauservice_test',
    'DB_PASSWORD'=>getenv('TEST_DB_PASSWORD') ?: '',
];
foreach ($settings as $name=>$value) { putenv($name.'='.$value); $_ENV[$name] = $_SERVER[$name] = $value; }
require __DIR__.'/../vendor/autoload.php';
$pdo = new PDO('mysql:host='.$settings['DB_HOST'].';port='.$settings['DB_PORT'].';dbname='.$database,
    $settings['DB_USERNAME'], $settings['DB_PASSWORD'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
fwrite(STDOUT, "Isolated test database: {$database}; server: {$version}\n");
if (stripos($version, 'mariadb') !== false) {
    fwrite(STDERR, "This runner requires MySQL; MariaDB does not verify MySQL compatibility.\n"); exit(1);
}
$process = proc_open([PHP_BINARY, __DIR__.'/../vendor/phpunit/phpunit/phpunit', '--configuration', __DIR__.'/../phpunit.xml'],
    [0=>STDIN, 1=>STDOUT, 2=>STDERR], $pipes, dirname(__DIR__));
exit(is_resource($process) ? proc_close($process) : 1);

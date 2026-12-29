<?php

// Disposable HTTP application, never boot the user's SQLite for browser tests.
$root = dirname(__DIR__);
$directory = $root.'/tmp/browser-test-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
mkdir($directory, 0700, true);
mkdir($directory.'/uploads', 0700, true);
$mysql = in_array('--mysql', $argv, true);
$database = $mysql ? getenv('TEST_DB_DATABASE') : $directory.'/database.sqlite';
if ($mysql && !preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/', $database ?: '')) {
    fwrite(STDERR, "MySQL requires an isolated TEST_DB_DATABASE ending in _test or _testing.\n"); exit(1);
}
if (!$mysql) touch($database);
$settings = [
    'APP_ENV'=>'local', 'APP_DEBUG'=>'false', 'APP_URL'=>'http://127.0.0.1:18080',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),
    'APP_CONFIG_CACHE'=>$directory.'/unused-config.php',
    'DB_CONNECTION'=>$mysql ? 'mysql' : 'sqlite', 'DB_DATABASE'=>$database, 'DB_URL'=>'',
    'DB_HOST'=>getenv('TEST_DB_HOST') ?: '127.0.0.1', 'DB_PORT'=>getenv('TEST_DB_PORT') ?: '3306',
    'DB_USERNAME'=>getenv('TEST_DB_USERNAME') ?: 'jauservice_test', 'DB_PASSWORD'=>getenv('TEST_DB_PASSWORD') ?: '',
    'SESSION_DRIVER'=>'database', 'SESSION_COOKIE'=>'jauservice_browser_test', 'SESSION_SECURE_COOKIE'=>'false',
    'CACHE_STORE'=>'database', 'CACHE_PREFIX'=>'browser-'.bin2hex(random_bytes(8)), 'MAIL_MAILER'=>'array', 'BCRYPT_ROUNDS'=>'4', 'QUEUE_CONNECTION'=>'sync',
    'FAMILY_STORAGE_PATH'=>$directory.'/files', 'BUSINESS_STORAGE_PATH'=>$directory.'/business-images',
    'PORTFOLIO_STORAGE_PATH'=>$directory.'/portfolio',
    'CATALOG_STORAGE_PATH'=>$directory.'/catalog',
    'EXAMPLES_STORAGE_PATH'=>$directory.'/examples',
    'BRAND_STORAGE_DISK'=>'brands', 'BRAND_STORAGE_PATH'=>$directory.'/brands',
    'AUDIT_LOG_CHANNELS'=>'audit_daily', 'AUDIT_LOG_PATH'=>$directory.'/audit.log',
    'AUDIT_LOG_ENABLED'=>'true', 'CLIENT_LOG_ENABLED'=>'true',
    'CREATIVE_ENABLED'=>'false', 'CREATIVE_BATCHES_ENABLED'=>'false', 'CREATIVE_BRAND_LIMITS'=>'{}',
];
foreach ($settings as $key=>$value) { putenv($key.'='.$value); $_ENV[$key] = $_SERVER[$key] = $value; }
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$batches = in_array('--batches', $argv, true);
if ($batches && ($settings['DB_HOST'] !== '127.0.0.1' || Illuminate\Support\Facades\Schema::getTables($mysql ? $database : null))) {
    throw new RuntimeException('Batch fixtures require an empty, disposable loopback database.');
}
Illuminate\Support\Facades\Artisan::call('migrate', ['--force'=>true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--class'=>'KinshipTypeSeeder', '--force'=>true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--class'=>'ServiceCatalogSeeder', '--force'=>true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--class'=>'ExampleSiteSeeder', '--force'=>true]);
$accounts=['adminEmail'=>'admin-'.bin2hex(random_bytes(6)).'@example.com','otherAdminEmail'=>'admin-'.bin2hex(random_bytes(6)).'@example.com','superadminEmail'=>'super-'.bin2hex(random_bytes(6)).'@example.com'];
foreach($accounts as $kind=>$email){
    $app->make(\App\Services\CreateAccount::class)->create('Administrador de prueba',$email,'MiClaveSegura2026');
    Illuminate\Support\Facades\Artisan::call($kind==='superadminEmail'?'app:superadmin':'app:admin',['email'=>$email]);
}
if ($batches) {
    require __DIR__.'/fixtures/creative-batch.php';
}
file_put_contents($root.'/tmp/browser-test-accounts.json',json_encode($accounts));
echo 'Isolated browser server: '.$settings['DB_CONNECTION'].' '.$database.PHP_EOL;
$process = proc_open([PHP_BINARY, '-d', 'upload_tmp_dir='.$directory.'/uploads', '-d', 'upload_max_filesize=20M', '-d', 'post_max_size=800M', '-d', 'max_file_uploads=38',
    '-S', '127.0.0.1:18080', '-t', $root.'/public', $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
    [0=>STDIN, 1=>STDOUT, 2=>STDERR], $pipes, $root.'/public');
exit(is_resource($process) ? proc_close($process) : 1);

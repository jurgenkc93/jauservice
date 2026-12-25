<?php

$root = dirname(__DIR__);
$mysql = in_array('--mysql', $argv, true);
$database = $mysql ? (getenv('TEST_DB_DATABASE') ?: '') : ':memory:';
if ($mysql && ! preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/', $database)) {
    throw new RuntimeException('Use a dedicated empty MySQL *_test database.');
}
foreach ([
    'APP_ENV' => 'testing', 'APP_CONFIG_CACHE' => $root.'/tmp/marketing-recovery-unused-config.php',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'DB_URL' => '',
    'DB_CONNECTION' => $mysql ? 'mysql' : 'sqlite', 'DB_DATABASE' => $database,
    'DB_HOST' => getenv('TEST_DB_HOST') ?: '127.0.0.1', 'DB_PORT' => getenv('TEST_DB_PORT') ?: '3306',
    'DB_USERNAME' => getenv('TEST_DB_USERNAME') ?: 'jauservice_test', 'DB_PASSWORD' => getenv('TEST_DB_PASSWORD') ?: '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'AUDIT_LOG_CHANNELS' => 'null',
] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function verifyRecovery(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

verifyRecovery(Schema::getTables($mysql ? $database : null) === [], 'Recovery test requires an empty disposable database.');
if ($mysql) {
    verifyRecovery(stripos(DB::selectOne('SELECT VERSION() AS version')->version, 'mariadb') === false, 'Use MySQL.');
}
$target = '2027_01_03_000000_extend_marketing_identity';
$paths = array_values(array_filter(glob($root.'/database/migrations/*.php'), fn ($path) => basename($path, '.php') < $target));
verifyRecovery(Artisan::call('migrate', ['--path' => $paths, '--realpath' => true, '--force' => true]) === 0, Artisan::output());
$user = DB::table('users')->insertGetId(['name' => 'Recovery fixture', 'email' => 'recovery@example.test', 'password' => 'test-only']);
$project = DB::table('business_projects')->insertGetId(['user_id' => $user, 'client_id' => 1, 'content' => '{}']);
$brand = DB::table('brands')->insertGetId(['project_id' => $project, 'name' => 'Preserved brand', 'profile' => '{}', 'guidelines' => '{}']);
DB::table('brand_audiences')->insert(['brand_id' => $brand, 'name' => 'Preserved audience', 'profile' => '{}']);
DB::table('brand_assets')->insert(['brand_id' => $brand, 'type' => 'logo', 'disk' => 'local', 'path' => 'fixture.png', 'format' => 'png', 'mime' => 'image/png', 'size' => 12]);
$interrupt = true;
DB::connection()->beforeExecuting(function ($query) use (&$interrupt) {
    if ($interrupt && str_starts_with(strtoupper($query), 'CREATE TRIGGER')) {
        throw new RuntimeException('Simulated failure before trigger creation');
    }
});
$migration = require $root.'/database/migrations/'.$target.'.php';
try {
    $migration->up();
    throw new RuntimeException('Expected interruption was not raised');
} catch (RuntimeException $exception) {
    verifyRecovery($exception->getMessage() === 'Simulated failure before trigger creation', $exception->getMessage());
}
$interrupt = false;
$original = [];
foreach (['brands', 'brand_assets', 'brand_audiences'] as $table) {
    $original[$table] = DB::table($table)->orderBy('id')->get()->toJson();
}
verifyRecovery(Artisan::call('migrate', ['--path' => [$root.'/database/migrations/'.$target.'.php'], '--realpath' => true, '--force' => true]) === 0, Artisan::output());
verifyRecovery(DB::table('migrations')->where('migration', $target)->exists(), 'Recovered migration not registered.');
foreach ($original as $table => $rows) {
    verifyRecovery(DB::table($table)->orderBy('id')->get()->toJson() === $rows, 'Recovery changed existing records or UUIDs: '.$table);
}
verifyRecovery(DB::table('brand_versions')->count() === 1 && DB::table('brand_changes')->count() === 1, 'Baseline history missing.');
$history = DB::table('brand_versions')->get()->toJson();
$changes = DB::table('brand_changes')->get()->toJson();
DB::unprepared('DROP TRIGGER brand_ai_policies_deny_delete');
$migration->up();
verifyRecovery(DB::table('brand_versions')->get()->toJson() === $history, 'Repeated recovery changed history.');
verifyRecovery(DB::table('brand_changes')->get()->toJson() === $changes, 'Repeated recovery duplicated baseline.');
foreach (['brand_versions', 'brand_ai_policies'] as $table) {
    foreach (['update', 'delete'] as $action) {
        $name = $table.'_deny_'.$action;
        $exists = $mysql
            ? DB::selectOne('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME=?', [$name])
            : DB::selectOne("SELECT name FROM sqlite_master WHERE type='trigger' AND name=?", [$name]);
        verifyRecovery((bool) $exists, 'Missing trigger: '.$name);
    }
}
foreach (['update', 'delete'] as $action) {
    try {
        if ($action === 'update') {
            DB::table('brand_versions')->update(['description' => 'Forbidden']);
        } else {
            DB::table('brand_versions')->delete();
        }
        throw new RuntimeException('Immutable history was modified.');
    } catch (Illuminate\Database\QueryException $exception) {
        verifyRecovery(str_contains($exception->getMessage(), 'Immutable marketing history'), 'Unexpected trigger error.');
    }
}
echo "Marketing recovery passed: partial schema, preserved data/UUIDs, baseline, repeated recovery and immutable triggers.\n";

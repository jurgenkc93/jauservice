<?php

// A dedicated, initially empty MySQL *_test schema is required. Never a production schema.
$root=dirname(__DIR__);
$database=getenv('TEST_DB_DATABASE') ?: '';
if (!preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/',$database)) {
    fwrite(STDERR,"Set TEST_DB_DATABASE to a dedicated empty MySQL *_test schema.\n");exit(1);
}
$host=getenv('TEST_DB_HOST') ?: '127.0.0.1';$port=getenv('TEST_DB_PORT') ?: '3306';
$username=getenv('TEST_DB_USERNAME') ?: 'jauservice_test';$password=getenv('TEST_DB_PASSWORD') ?: '';
$pdo=new PDO("mysql:host={$host};port={$port};dbname={$database}",$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if (stripos($pdo->getAttribute(PDO::ATTR_SERVER_VERSION),'mariadb') !== false) throw new RuntimeException('MySQL is required.');
if ($pdo->query('SHOW TABLES')->fetchAll()) throw new RuntimeException('The deployment test requires an empty dedicated schema; it will not clear an existing one.');
$relativeDirectory='tmp/deploy-test-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
$directory=$root.'/'.$relativeDirectory;
foreach (['/storage/app/private','/storage/framework/cache/data','/storage/framework/sessions','/storage/framework/views','/storage/logs','/cache'] as $path) mkdir($directory.$path,0700,true);
$testKey='base64:'.base64_encode(random_bytes(32));
$environment=array_merge(getenv(),[
    'APP_ENV'=>'production','APP_DEBUG'=>'false','APP_URL'=>'https://jauservice.com','ASSET_URL'=>'https://jauservice.com',
    'APP_KEY'=>$testKey,'DB_CONNECTION'=>'mysql','DB_URL'=>'','DB_HOST'=>$host,'DB_PORT'=>$port,'DB_DATABASE'=>$database,
    'DB_USERNAME'=>$username,'DB_PASSWORD'=>$password,'CACHE_STORE'=>'database','SESSION_DRIVER'=>'database','SESSION_ENCRYPT'=>'true',
    'MAIL_MAILER'=>'array','QUEUE_CONNECTION'=>'sync','LOG_CHANNEL'=>'stderr','LOG_LEVEL'=>'warning',
    'AUDIT_LOG_CHANNELS'=>'audit_daily','AUDIT_LOG_PATH'=>$directory.'/audit.log',
    'APP_CONFIG_CACHE'=>$relativeDirectory.'/cache/config.php','APP_ROUTES_CACHE'=>$relativeDirectory.'/cache/routes.php',
    'APP_SERVICES_CACHE'=>$relativeDirectory.'/cache/services.php','APP_PACKAGES_CACHE'=>$relativeDirectory.'/cache/packages.php',
    'APP_EVENTS_CACHE'=>$relativeDirectory.'/cache/events.php','VIEW_COMPILED_PATH'=>$directory.'/storage/framework/views',
    'FAMILY_STORAGE_PATH'=>$directory.'/storage/app/private/family','DEPLOY_TEST_DIRECTORY'=>$directory,
    'CATALOG_STORAGE_PATH'=>$directory.'/storage/app/private/catalog',
]);
$run=function(array $arguments,array $overrides=[]) use ($root,$environment,$testKey) {
    $process=proc_open([PHP_BINARY,$root.'/tests/production-artisan.php',...$arguments],
        [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,array_merge($environment,$overrides));
    fclose($pipes[0]);$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);
    fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($process);
    if (str_contains($output.$error,$testKey)) throw new RuntimeException('Key was disclosed.');
    if ($code !== 0) fwrite(STDERR,$output.$error);
    return $code;
};
try {
    if ($run(['app:production-prepare','--lock-timeout=0']) !== 0) throw new RuntimeException('First production preparation failed.');
    $triggers=$pdo->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['brand_versions','brand_ai_policies'] as $table) {
        foreach (['update','delete'] as $action) {
            if (!in_array($table.'_deny_'.$action,$triggers,true)) throw new RuntimeException('Immutable marketing history trigger missing.');
        }
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) throw new RuntimeException('A demo user was seeded.');
    $catalogue=(int)$pdo->query('SELECT COUNT(*) FROM kinship_types')->fetchColumn();
    if ($catalogue !== 185) throw new RuntimeException('Catalogue missing or duplicated.');
    if ((int)$pdo->query('SELECT COUNT(*) FROM catalog_packages')->fetchColumn() !== 14) throw new RuntimeException('Service packages missing.');
    $pdo->exec("UPDATE catalog_packages SET price='Custom' WHERE code='desarrollo'");
    $cached=require $directory.'/cache/config.php';
    if ($cached['app']['key'] !== $testKey || $cached['database']['default'] !== 'mysql') throw new RuntimeException('Wrong runtime configuration cached.');
    $insert=$pdo->prepare('INSERT INTO users (name,email,password,created_at,updated_at) VALUES (?,?,?,?,?)');
    $insert->execute(['Deployment preservation fixture','deploy-fixture@example.com',password_hash('test-only',PASSWORD_BCRYPT),date('Y-m-d H:i:s'),date('Y-m-d H:i:s')]);
    $user=$pdo->lastInsertId();
    $insert=$pdo->prepare('INSERT INTO business_projects (user_id,client_id,content,created_at,updated_at) VALUES (?,?,?,?,?)');
    $insert->execute([$user,1,json_encode(['id'=>1,'name'=>'Preserved business','type'=>'Negocio','description'=>'Test only','icon'=>'▦']),date('Y-m-d H:i:s'),date('Y-m-d H:i:s')]);
    $before=$pdo->query('SELECT * FROM business_projects')->fetchAll(PDO::FETCH_ASSOC);
    $migrations=(int)$pdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn();
    if ($run(['app:production-prepare','--lock-timeout=0']) !== 0) throw new RuntimeException('Repeat preparation failed.');
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 1
        || (int)$pdo->query('SELECT COUNT(*) FROM kinship_types')->fetchColumn() !== $catalogue
        || $pdo->query("SELECT price FROM catalog_packages WHERE code='desarrollo'")->fetchColumn() !== 'Custom'
        || (int)$pdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn() !== $migrations
        || $pdo->query('SELECT * FROM business_projects')->fetchAll(PDO::FETCH_ASSOC) !== $before) throw new RuntimeException('Repeat preparation changed existing data.');
    $lockName='jauservice:deploy:'.substr(hash('sha256',$database),0,32);
    $lock=$pdo->prepare('SELECT GET_LOCK(?,0)');$lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) throw new RuntimeException('Cannot create contention test lock.');
    if ($run(['app:production-prepare','--lock-timeout=0']) === 0) throw new RuntimeException('Concurrent deployment was not blocked.');
    $release=$pdo->prepare('SELECT RELEASE_LOCK(?)');$release->execute([$lockName]);
    // Fail before touching the DB if a cached production config is pointed at SQLite.
    $cached['database']['default']='sqlite';file_put_contents($directory.'/cache/config.php','<?php return '.var_export($cached,true).';');
    if ($run(['app:production-prepare','--lock-timeout=0']) === 0) throw new RuntimeException('SQLite production preparation was not refused.');
    if ($run(['config:clear']) !== 0 || $run(['app:production-prepare','--lock-timeout=0']) !== 0) throw new RuntimeException('Runtime preparation did not recover from stale cache.');
    echo "Production preparation passed: MySQL schema/catalogue, existing APP_KEY, repeatable startup, preserved user/business data, concurrent deployment lock and SQLite refusal.\n";
} finally {
    // Cache files may contain environment secrets inherited from a developer machine. Never retain them.
    foreach (['config.php','routes.php','services.php','packages.php','events.php'] as $name) {
        $file=$directory.'/cache/'.$name;if(is_file($file))unlink($file);
    }
}
